<?php
$usuarioActual = $_SESSION["usuario"];

require_once __DIR__ . '/../model/PartidaOnlineDAO.php';
$partidaDAO = new PartidaOnlineDAO();
$jugadoresData = $partidaDAO->obtenerJugadores($_SESSION["idPartidaOnline"]);

$jugadores = array_column($jugadoresData, 'apodo');

$otrosJugadores = array_filter($jugadores, function($jugador) use ($usuarioActual) {
    return $jugador !== $usuarioActual;
});

require_once __DIR__ . '/../model/ManoDAO.php';
$manoDAO = new ManoDAO();
$miMano = $manoDAO->obtenerMano($_SESSION["idPartidaOnline"], $usuarioActual);

if (!is_array($miMano)) {
    $miMano = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Tablero - Drafto Craft</title>
  <link rel="icon" type="image/png" href="assets/Imagenes/Logo.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>

  <style>
    body{
      background-image: url("assets/Imagenes/fondoTablero.png");
      background-repeat: no-repeat;
      background-size: cover;
      background-attachment: fixed;
      min-height: 100vh;
    }

    #tablero {
      max-width: 455px;
      margin: 0 auto;
      position: relative;
    }

    .tablero-wrapper {
      max-width: 455px;
      margin: 0 auto;
      position: relative;
    }

    .tablero-img {
      width: 100%;
      height: auto;
      display: block;
    }

    .tablero-container {
      background: rgba(255, 255, 255, 0.95);
      padding: 20px;
      border-radius: 10px;
      margin-bottom: 20px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }

    .tablero-principal {
      border: 3px solid #4CAF50;
    }

    .tablero-otro {
      border: 2px solid #FF9800;
    }

    .nombre-jugador {
      text-align: center;
      font-weight: bold;
      font-size: 18px;
      margin-bottom: 15px;
      padding: 10px;
      border-radius: 5px;
    }

    .nombre-jugador.actual {
      background: linear-gradient(135deg, #4CAF50, #45a049);
      color: white;
    }

    .nombre-jugador.otro {
      background: linear-gradient(135deg, #FF9800, #F57C00);
      color: white;
    }

    .mobs-container {
      background: rgba(255, 255, 255, 0.9);
      padding: 15px;
      border-radius: 10px;
      margin-bottom: 20px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    .dino-img {
      width: 60px;
      height: 60px;
      cursor: grab;
      transition: transform 0.2s;
      border-radius: 8px;
      background: white;
      padding: 5px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .dino-img:hover {
      transform: scale(1.15);
    }

    .dino-img:active {
      cursor: grabbing;
    }

    .dino-img.dragging {
      opacity: 0.5;
      cursor: grabbing;
    }

    /* Panel del turno */
    .turno-container {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 15px 20px;
      border-radius: 10px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }

    /* Panel del dado */
    .dado-panel {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.8);
      z-index: 9999;
      display: flex;
      justify-content: center;
      align-items: center;
      animation: fadeIn 0.3s ease-out;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }

    .dado-content {
      background: white;
      padding: 40px;
      border-radius: 20px;
      text-align: center;
      max-width: 500px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    }

    .dado-zona {
      margin: 30px 0;
      min-height: 200px;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .dado-imagen {
      width: 180px;
      height: 180px;
      cursor: pointer;
      transition: transform 0.3s;
      border-radius: 15px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }

    .dado-imagen:hover {
      transform: scale(1.1) rotate(5deg);
    }

    .dado-imagen.lanzando {
      animation: lanzarDado 1.5s ease-in-out;
      pointer-events: none;
    }

    @keyframes lanzarDado {
      0% { transform: scale(1) rotate(0deg); }
      25% { transform: scale(0.8) rotate(180deg); }
      50% { transform: scale(1.2) rotate(360deg); }
      75% { transform: scale(0.9) rotate(540deg); }
      100% { transform: scale(1) rotate(720deg); }
    }

    .dado-resultado {
      animation: aparecer 0.5s ease-out;
    }

    @keyframes aparecer {
      from {
        opacity: 0;
        transform: scale(0.5);
      }
      to {
        opacity: 1;
        transform: scale(1);
      }
    }

    /* Mensaje de espera */
    .mensaje-espera {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      color: white;
      padding: 20px;
      border-radius: 10px;
      text-align: center;
      margin-bottom: 20px;
      animation: pulsar 2s infinite;
    }

    @keyframes pulsar {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.02); }
    }

    /* Estilos de los recintos */
    .recinto {
      position: absolute;
      display: grid;
      background-color: rgba(0, 0, 0, 0);
      justify-items: center;
      align-items: center;
      gap: 1px;
      transition: background-color 0.3s;
    }

    .recinto.drag-over {
      background-color: rgba(76, 175, 80, 0.3);
      border: 2px dashed #4CAF50;
    }

    .recinto img {
      max-width: 100%;
      height: auto;
      top: 10%;
      justify-self: center;
      align-self: center;
      object-fit: contain;
      pointer-events: none;
    }

    .recinto.equivalencia {
      top: 2%; 
      left: 1%;
      width: 36%; 
      height: 20%; 
      grid-template-columns: repeat(6, 1fr);
    }

    .recinto.equivalencia img {
      max-width: 125%;
    }

    .recinto.equivalencia img:nth-child(1),
    .recinto.equivalencia img:nth-child(2),
    .recinto.equivalencia img:nth-child(3) {
      transform: translateX(12px);
    }

    .recinto.equivalencia img:nth-child(4) {
      transform: translateX(8px);
    }

    .recinto.equivalencia img:nth-child(5) {
      transform: translateX(5px);
    }

    .recinto.triada {
      top: 33%; 
      left: 2%; 
      width: 31%; 
      height: 20%;
      grid-template-columns: repeat(5, 1fr);
    }

    .recinto.triada img {
      max-width: 120%;
    }

    .recinto.triada img:nth-child(1) {
      grid-column: 2;
    }

    .recinto.diferencia {
      top: 45%; 
      left: 58%; 
      width: 36%; 
      height: 20%;
      grid-template-columns: repeat(6, 1fr);
    }

    .recinto.diferencia img {
      max-width: 125%;
    }

    .recinto.diferencia img:nth-child(1) {
      transform: translateX(-3px);
    }

    .recinto.diferencia img:nth-child(2) {
      transform: translateX(-3px);
    }

    .recinto.diferencia img:nth-child(3) {
      transform: translateX(-6px);
    }

    .recinto.diferencia img:nth-child(4) {
      transform: translateX(-10px);
    }

    .recinto.diferencia img:nth-child(5),
    .recinto.diferencia img:nth-child(6) {
      transform: translateX(-11px);
    }

    .recinto.rey {
      top: 3%; 
      left: 74.5%; 
      width: 22%; 
      height: 14%;
      grid-template-columns: repeat(3, 1fr);
    }

    .recinto.rey img:nth-child(1) {
      grid-column: 2;
    }

    .recinto.amor {
      top: 74%; 
      left: 3.5%; 
      width: 27%; 
      height: 19%;
      grid-template-columns: repeat(3, 1fr);
      grid-template-rows: repeat(2, 1fr);
    }

    .recinto.soledad {
      top: 72%; 
      left: 69%; 
      width: 27%; 
      height: 23%;
      grid-template-columns: repeat(3, 1fr);
    }

    .recinto.soledad img:nth-child(1) {
      grid-column: 2;
    }

    .recinto.rio {
      top: 77.5%; 
      left: 34%; 
      width: 33%; 
      height: 22%;
      grid-template-columns: repeat(4, 1fr);
      grid-template-rows: repeat(3, 1fr);
      align-items: center;
      justify-items: center;
    }

    .recinto.rio img {
      width: 93%;
      height: 93%;
      object-fit: contain;
    }
  </style>
</head>
<body>

  <!-- Navbar -->
  <nav class="navbar navbar-dark bg-dark">
    <div class="container-fluid">
      <span class="navbar-brand mb-0 h1">
        🎮 Drafto Craft - Partida Online
      </span>
      <button type="button" id="abandonar" class="btn btn-outline-danger">
        🚪 Abandonar Partida
      </button>
    </div>
  </nav>

  <div class="container py-4">

    <!-- Panel de Control del Turno -->
    <div class="turno-container mb-4">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h5 class="mb-0">
            🎲 Ronda <span id="rondaActual">1</span> - Turno <span id="turnoActual">1</span>
          </h5>
        </div>
        <div id="infoTurno" class="text-end">
          <small class="text-muted">Cargando...</small>
        </div>
      </div>
    </div>

    <!-- Modal/Panel del Dado -->
    <div id="panelDado" class="dado-panel" style="display: none;">
      <div class="dado-content">
        <h4 id="dadoTitulo">¡Tu turno de lanzar el dado!</h4>
        <div id="dadoZona" class="dado-zona">
          <!-- Aquí aparecerá el dado -->
        </div>
        <p id="dadoMensaje" class="mt-3"></p>
      </div>
    </div>

    <!-- Mobs Disponibles (Mano del Jugador) -->
    <div class="mobs-container">
      <h5 class="text-center mb-3">🦖 Tu Mano (<span id="contadorMano"><?= count($miMano) ?></span> figuras)</h5>
      <div id="dinosaurios" class="d-flex flex-wrap gap-2 justify-content-center">
        <?php foreach ($miMano as $index => $figura): ?>
          <img 
            src="assets/Fichas/<?= htmlspecialchars($figura) ?>.png" 
            id="figura-<?= $index ?>" 
            class="dino-img bloqueada" 
            draggable="false" 
            data-figura="<?= htmlspecialchars($figura) ?>"
            alt="<?= htmlspecialchars($figura) ?>"
          />
        <?php endforeach; ?>
      </div>
      <small id="mensajeMano" class="text-center d-block mt-2 text-muted">
        Esperando a que se lance el dado...
      </small>
    </div>

    <!-- Tablero Principal (Jugador Actual) -->
    <div class="tablero-container tablero-principal">
      <div class="nombre-jugador actual">
        ⭐ <?= htmlspecialchars($usuarioActual) ?> (Tu tablero)
      </div>
      <div id="tablero" class="position-relative">
        <img src="assets/Imagenes/Tablero.jpg" class="tablero-img" alt="Tu tablero" />
        
        <!-- Zonas de drop para cada recinto -->
        <div class="recinto equivalencia" data-recinto="equivalencia"></div>
        <div class="recinto triada" data-recinto="triada"></div>
        <div class="recinto diferencia" data-recinto="diferencia"></div>
        <div class="recinto rey" data-recinto="rey"></div>
        <div class="recinto amor" data-recinto="amor"></div>
        <div class="recinto soledad" data-recinto="soledad"></div>
        <div class="recinto rio" data-recinto="rio"></div>
      </div>
    </div>

    <!-- Tableros de Otros Jugadores -->
    <?php foreach ($otrosJugadores as $jugador): ?>
      <div class="tablero-container tablero-otro" data-jugador="<?= htmlspecialchars($jugador) ?>">
        <div class="nombre-jugador otro">
          👤 <?= htmlspecialchars($jugador) ?>
        </div>
        <div class="tablero-wrapper position-relative">
          <img src="assets/Imagenes/Tablero.jpg" class="tablero-img" alt="Tablero de <?= htmlspecialchars($jugador) ?>" />
          
          <!-- Zonas de recintos para mostrar figuras de otros jugadores -->
          <div class="recinto equivalencia" data-recinto="equivalencia" data-otro-jugador="true"></div>
          <div class="recinto triada" data-recinto="triada" data-otro-jugador="true"></div>
          <div class="recinto diferencia" data-recinto="diferencia" data-otro-jugador="true"></div>
          <div class="recinto rey" data-recinto="rey" data-otro-jugador="true"></div>
          <div class="recinto amor" data-recinto="amor" data-otro-jugador="true"></div>
          <div class="recinto soledad" data-recinto="soledad" data-otro-jugador="true"></div>
          <div class="recinto rio" data-recinto="rio" data-otro-jugador="true"></div>
        </div>
      </div>
    <?php endforeach; ?>

  </div>

  <!-- Modal Abandonar Partida -->
  <div class="modal fade" id="AbandonarPartida" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title">⚠️ Confirmar Abandono</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>¿Deseas abandonar la partida?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No</button>
          <a href="index.php?ruta=limpiarDatos" class="btn btn-danger">Sí, abandonar</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const JUGADORES = <?php echo json_encode($jugadores); ?>;
    const USUARIO_ACTUAL = "<?php echo htmlspecialchars($usuarioActual); ?>";
    
    // Modal abandonar
    const modal = new bootstrap.Modal('#AbandonarPartida');
    document.getElementById('abandonar').addEventListener('click', () => modal.show());
  </script>

  <!-- Sistema de Drag & Drop y Dado -->
  <script>
    let figuraArrastrada = null;
    let elementoArrastrado = null;
    let pollingInterval = null;
    let pollingTurnoInterval = null;
    let estadoTableros = {};
    let estadoTurnoActual = null;
    let yaColoque = false;
    let manoActual = [];

    const CARAS_DADO = {
      'aldea': 'Aldea.png',
      'minas': 'Minas.png', 
      'nether': 'Nether.png',
      'overWorld': 'OverWorld.png',
      'sinCreeper': 'SinCreeper.png',
      'sinMobs': 'SinMobs.png'
    };

    // ========== SISTEMA DE DADO Y CONTROL ==========

async function actualizarEstadoTurno() {
  try {
    const response = await fetch('index.php?ruta=obtenerEstadoTurno');
    const data = await response.json();

    if (data.success) {
      const turnoAnterior = estadoTurnoActual ? `${estadoTurnoActual.ronda}-${estadoTurnoActual.turno}` : null;
      const turnoNuevo = `${data.ronda}-${data.turno}`;
      
      estadoTurnoActual = data;
      
      // 🏁 DETECTAR FIN DE PARTIDA
      if (data.ronda === 2 && data.turno > 6) {
        console.log('🏁 PARTIDA FINALIZADA - Redirigiendo a resultados...');
        detenerPolling();
        setTimeout(() => {
          window.location.href = 'index.php?ruta=finPartidaOnline';
        }, 2000);
        return;
      }
      
      // Actualizar UI
      document.getElementById('rondaActual').textContent = data.ronda;
      document.getElementById('turnoActual').textContent = data.turno;
      
      // Si cambió el turno, recargar la mano
      if (turnoAnterior && turnoAnterior !== turnoNuevo) {
        console.log('🔄 Cambio de turno detectado, recargando mano...');
        actualizarMano(data.mi_mano);
        yaColoque = false;
      }
      
      const esMiTurno = data.jugador_dado === USUARIO_ACTUAL;
      const dadoLanzado = data.dado_lanzado;
      
      // Control del dado
      if (!dadoLanzado) {
        bloquearFiguras();
        if (esMiTurno) {
          mostrarPanelLanzarDado();
        } else {
          mostrarMensajeEspera(data.jugador_dado);
        }
      } else {
        desbloquearFiguras();
        mostrarResultadoDado(data.cara_dado);
        ocultarPanelDado();
      }
      
      actualizarInfoTurno(data);
    }
  } catch (error) {
    console.error('❌ Error al obtener estado del turno:', error);
  }
}

    /**
     * Actualiza la mano visualmente
     */
 function actualizarMano(nuevaMano) {
  console.log('=== ACTUALIZAR MANO ===');
  console.log('🎲 Nueva mano:', nuevaMano);
  
  manoActual = nuevaMano;
  const container = document.getElementById('dinosaurios');
  container.innerHTML = '';
  
  nuevaMano.forEach((figura, index) => {
    const img = document.createElement('img');
    img.src = `assets/Fichas/${figura}.png`;
    img.id = `figura-${index}`;
    img.className = 'dino-img bloqueada';
    img.draggable = false; // Empieza bloqueada
    img.dataset.figura = figura;
    img.alt = figura;
    
    container.appendChild(img);
  });
  
  document.getElementById('contadorMano').textContent = nuevaMano.length;
  console.log(`✅ Mano actualizada: ${nuevaMano.length} figuras`);
  
  // IMPORTANTE: Configurar los eventos DESPUÉS de añadir al DOM
  configurarEventosDrag();
}

  function configurarEventosDrag() {
  console.log('=== CONFIGURAR EVENTOS DRAG ===');
  
  const figuras = document.querySelectorAll('.dino-img');
  console.log('🎲 Configurando eventos para', figuras.length, 'figuras');
  
  figuras.forEach(img => {
    // Remover listeners antiguos clonando el elemento (truco para limpiar eventos)
    const nuevoImg = img.cloneNode(true);
    img.parentNode.replaceChild(nuevoImg, img);
    
    // Añadir eventos al elemento nuevo
    nuevoImg.addEventListener('dragstart', function(e) {
      console.log('=== DRAGSTART ===');
      console.log('🖱️ Figura:', this.dataset.figura);
      console.log('🔒 Bloqueada?', this.classList.contains('bloqueada'));
      console.log('✋ yaColoque?', yaColoque);
      console.log('🎲 Dado lanzado?', estadoTurnoActual?.dado_lanzado);
      
      if (this.classList.contains('bloqueada') || yaColoque) {
        console.log('❌ DRAGSTART BLOQUEADO');
        e.preventDefault();
        return;
      }
      
      console.log('✅ DRAGSTART PERMITIDO');
      figuraArrastrada = this.dataset.figura;
      elementoArrastrado = this;
      this.classList.add('dragging');
      e.dataTransfer.effectAllowed = 'move';
      e.dataTransfer.setData('text/plain', this.dataset.figura); // Añadir datos
    });

    nuevoImg.addEventListener('dragend', function(e) {
      console.log('=== DRAGEND ===');
      this.classList.remove('dragging');
      figuraArrastrada = null;
      elementoArrastrado = null;
    });
  });
  
  console.log('✅ Eventos configurados');
}

    /**
     * Bloquea las figuras (no se puede arrastrar)
     */
    function bloquearFiguras() {
      const mensajeMano = document.getElementById('mensajeMano');
      mensajeMano.textContent = '🔒 Esperando a que se lance el dado...';
      mensajeMano.style.color = '#dc3545';
      
      document.querySelectorAll('.dino-img').forEach(img => {
        img.classList.add('bloqueada');
        img.draggable = false;
        img.style.cursor = 'not-allowed';
      });
    }

    /**
     * Desbloquea las figuras (se puede arrastrar)
     */
  function desbloquearFiguras() {
  
  if (yaColoque) {
    console.log('⚠️ No se desbloquean porque yaColoque = true');
    return;
  }
  
  const mensajeMano = document.getElementById('mensajeMano');
  mensajeMano.textContent = '✅ ¡Puedes colocar tu figura!';
  mensajeMano.style.color = '#28a745';
  
  const figuras = document.querySelectorAll('.dino-img');
  console.log('🎲 Desbloqueando', figuras.length, 'figuras');
  
  figuras.forEach(img => {
    img.classList.remove('bloqueada');
    img.draggable = true;
    img.style.cursor = 'grab';
    img.style.opacity = '1';
    img.style.filter = 'none';
  });
  
  console.log('✅ Figuras desbloqueadas');
  
  // IMPORTANTE: Reconfigurar eventos después de desbloquear
  configurarEventosDrag();
}

    function mostrarPanelLanzarDado() {
      const panel = document.getElementById('panelDado');
      const zona = document.getElementById('dadoZona');
      const titulo = document.getElementById('dadoTitulo');
      const mensaje = document.getElementById('dadoMensaje');
      
      titulo.textContent = '¡Tu turno de lanzar el dado!';
      mensaje.textContent = 'Haz clic en el dado para lanzarlo';
      
      const caraInicial = Object.keys(CARAS_DADO)[Math.floor(Math.random() * 6)];
      zona.innerHTML = `
        <img 
          src="assets/Imagenes/${CARAS_DADO[caraInicial]}" 
          class="dado-imagen" 
          id="dadoClickeable"
          alt="Dado"
        />
      `;
      
      document.getElementById('dadoClickeable').addEventListener('click', lanzarDado);
      panel.style.display = 'flex';
    }

    function mostrarMensajeEspera(jugadorTurno) {
      const infoTurno = document.getElementById('infoTurno');
      infoTurno.innerHTML = `
        <div class="mensaje-espera">
          ⏳ Esperando a que <strong>${jugadorTurno}</strong> lance el dado...
        </div>
      `;
    }

    async function lanzarDado() {
      const dadoImg = document.getElementById('dadoClickeable');
      const mensaje = document.getElementById('dadoMensaje');
      
      dadoImg.classList.add('lanzando');
      mensaje.textContent = '🎲 Lanzando el dado...';
      
      try {
        const response = await fetch('index.php?ruta=lanzarDado', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' }
        });
        
        const data = await response.json();
        
        if (data.success) {
          setTimeout(() => {
            mostrarResultadoLocal(data.cara);
            setTimeout(() => {
              ocultarPanelDado();
            }, 2000);
          }, 1500);
        } else {
          alert('Error: ' + data.error);
          dadoImg.classList.remove('lanzando');
        }
      } catch (error) {
        console.error('❌ Error al lanzar dado:', error);
        alert('Error de conexión');
        dadoImg.classList.remove('lanzando');
      }
    }

    function mostrarResultadoLocal(cara) {
      const zona = document.getElementById('dadoZona');
      const titulo = document.getElementById('dadoTitulo');
      const mensaje = document.getElementById('dadoMensaje');
      
      titulo.textContent = '¡Resultado del dado!';
      mensaje.textContent = `Cayó: ${cara.toUpperCase()}`;
      
      zona.innerHTML = `
        <img 
          src="assets/Imagenes/${CARAS_DADO[cara]}" 
          class="dado-imagen dado-resultado" 
          alt="${cara}"
        />
      `;
    }

    function mostrarResultadoDado(cara) {
      if (!cara) return;
      
      const infoTurno = document.getElementById('infoTurno');
      infoTurno.innerHTML = `
        <div class="d-flex align-items-center gap-2">
          <img src="assets/Imagenes/${CARAS_DADO[cara]}" style="width: 50px; height: 50px; border-radius: 8px;" alt="${cara}">
          <div>
            <strong>Dado:</strong> ${cara.toUpperCase()}<br>
            <small class="text-muted">Coloca tu figura</small>
          </div>
        </div>
      `;
    }

    function ocultarPanelDado() {
      document.getElementById('panelDado').style.display = 'none';
    }

    function actualizarInfoTurno(data) {
      const pendientes = data.jugadores_pendientes || [];
      const yoColoque = !pendientes.includes(USUARIO_ACTUAL);
      
      if (yoColoque && !yaColoque) {
        yaColoque = true;
        bloquearFiguras();
        
        const mensajeMano = document.getElementById('mensajeMano');
        mensajeMano.textContent = '✅ Ya colocaste tu figura. Esperando a los demás...';
        mensajeMano.style.color = '#6c757d';
      }
    }

    // ========== DRAG & DROP ==========

// ========== DRAG & DROP CON VALIDACIONES ==========

const TODOS_RECINTOS = ["equivalencia", "soledad", "diferencia", "rey", "rio", "amor", "triada"];

const RESTRICCIONES_DADO = {
  "overWorld": ["equivalencia", "rey", "triada", "rio"],
  "nether": ["diferencia", "amor", "soledad", "rio"],
  "aldea": ["rey", "soledad", "diferencia", "rio"],
  "minas": ["equivalencia", "amor", "triada", "rio"],
  "sinCreeper": TODOS_RECINTOS,
  "sinMobs": TODOS_RECINTOS
};

// Configurar eventos de recintos una sola vez al cargar
function configurarEventosRecintos() {
  console.log('=== CONFIGURAR EVENTOS RECINTOS ===');
  
  document.querySelectorAll('.recinto:not([data-otro-jugador])').forEach(recinto => {
    
    recinto.addEventListener('dragover', function(e) {
      if (yaColoque || !estadoTurnoActual?.dado_lanzado) return;
      
      // Validar si el recinto está permitido por el dado
      if (!recintoPermitidoPorDado(this.dataset.recinto)) {
        return; // No permitir dragover
      }
      
      e.preventDefault();
      e.dataTransfer.dropEffect = 'move';
      this.classList.add('drag-over');
    });

    recinto.addEventListener('dragleave', function(e) {
      this.classList.remove('drag-over');
    });

    recinto.addEventListener('drop', function(e) {
      if (yaColoque || !estadoTurnoActual?.dado_lanzado) return;
      
      e.preventDefault();
      this.classList.remove('drag-over');

      if (figuraArrastrada && elementoArrastrado) {
        colocarFiguraEnRecinto(this, figuraArrastrada, elementoArrastrado);
      }
    });
  });
  
  console.log('✅ Eventos de recintos configurados');
}

/**
 * Verifica si el recinto está permitido según el dado lanzado
 */
function recintoPermitidoPorDado(nombreRecinto) {
  const caraDado = estadoTurnoActual?.cara_dado;
  const yoLanceElDado = estadoTurnoActual?.jugador_dado === USUARIO_ACTUAL;
  
  // Si yo lancé el dado, puedo colocar en cualquier recinto
  if (yoLanceElDado) {
    console.log('✅ Yo lancé el dado, todos los recintos permitidos');
    return true;
  }
  
  // Si otro lanzó, verificar restricciones del dado
  if (!caraDado || !RESTRICCIONES_DADO[caraDado]) {
    console.log('⚠️ Cara de dado desconocida:', caraDado);
    return true; // Por defecto permitir
  }
  
  const recintosPermitidos = RESTRICCIONES_DADO[caraDado];
  const permitido = recintosPermitidos.includes(nombreRecinto);
  
  console.log(`🎲 Dado: ${caraDado}, Recinto: ${nombreRecinto}, Permitido: ${permitido}`);
  
  return permitido;
}

/**
 * Obtiene el estado actual del tablero del jugador desde el servidor
 */
async function obtenerEstadoTablero() {
  try {
    const response = await fetch('index.php?ruta=obtenerColocaciones');
    const data = await response.json();
    
    if (data.success && data.tableros[USUARIO_ACTUAL]) {
      // Convertir array de colocaciones a objeto por recinto
      const tablero = {
        equivalencia: [],
        diferencia: [],
        triada: [],
        amor: [],
        rio: [],
        rey: [],
        soledad: []
      };
      
      data.tableros[USUARIO_ACTUAL].forEach(colocacion => {
        tablero[colocacion.recinto].push(colocacion.figura);
      });
      
      return tablero;
    }
    
    // Si no hay datos, retornar tablero vacío
    return {
      equivalencia: [],
      diferencia: [],
      triada: [],
      amor: [],
      rio: [],
      rey: [],
      soledad: []
    };
  } catch (error) {
    console.error('❌ Error al obtener estado del tablero:', error);
    return {
      equivalencia: [],
      diferencia: [],
      triada: [],
      amor: [],
      rio: [],
      rey: [],
      soledad: []
    };
  }
}

/**
 * Valida las reglas del recinto
 */
function validarRecinto(recinto, figura, tablero) {
  const figurasEnRecinto = tablero[recinto] || [];
  
  console.log(`🔍 Validando ${recinto}:`, figurasEnRecinto);
  
  switch (recinto) {
    case "equivalencia":
      // Solo mismo tipo de figura, max 6
      return figurasEnRecinto.length === 0 || 
             (figurasEnRecinto.length < 6 && figurasEnRecinto.includes(figura));

    case "diferencia":
      // Todos distintos tipos, max 6
      return figurasEnRecinto.length < 6 && !figurasEnRecinto.includes(figura);

    case "triada":
      // Max 3 figuras
      return figurasEnRecinto.length < 3;
  
    case "amor":
      // Max 6 figuras
      return figurasEnRecinto.length < 6;

    case "rio":
      // Max 12 figuras
      return figurasEnRecinto.length < 12;
     
    case "rey":
      // Max 1 figura
      return figurasEnRecinto.length < 1;

    case "soledad":
      // Max 1 figura
      return figurasEnRecinto.length < 1;
      
    default:
      return false;
  }
}

/**
 * Valida las reglas especiales del dado (solo si otro jugador lanzó)
 */
function validarDado(caraDado, recinto, tablero) {
  const figurasEnRecinto = tablero[recinto] || [];
  
  switch(caraDado) {
    case "sinMobs":
      // El recinto debe estar vacío
      const vacio = figurasEnRecinto.length === 0;
      console.log(`🎲 sinMobs: recinto ${vacio ? 'vacío' : 'ocupado'}`);
      return vacio;
    
    case "sinCreeper":
      // No puede haber creepers en el recinto
      const tieneCreeper = figurasEnRecinto.includes("creeper");
      console.log(`🎲 sinCreeper: ${tieneCreeper ? 'tiene creeper ❌' : 'sin creeper ✅'}`);
      return !tieneCreeper;
      
    default:
      return true;
  }
}

async function colocarFiguraEnRecinto(recinto, tipoFigura, elementoHTML) {
  const nombreRecinto = recinto.dataset.recinto;
  
  console.log('=== INTENTANDO COLOCAR FIGURA ===');
  console.log('📍 Recinto:', nombreRecinto);
  console.log('🦖 Figura:', tipoFigura);
  
  // Obtener estado actual del tablero
  const tablero = await obtenerEstadoTablero();
  
  // 1. Validar restricción del dado (solo si otro jugador lanzó)
  const yoLanceElDado = estadoTurnoActual?.jugador_dado === USUARIO_ACTUAL;
  const caraDado = estadoTurnoActual?.cara_dado;
  
  if (!yoLanceElDado) {
    console.log('👤 Otro jugador lanzó el dado, validando restricciones...');
    
    // Verificar que el recinto esté permitido
    if (!recintoPermitidoPorDado(nombreRecinto)) {
      alert(`❌ El dado ${caraDado} no permite colocar en ${nombreRecinto}`);
      return;
    }
    
    // Validar reglas especiales del dado (sinMobs, sinCreeper)
    if ((caraDado === "sinMobs" || caraDado === "sinCreeper") && nombreRecinto !== "rio") {
      if (!validarDado(caraDado, nombreRecinto, tablero)) {
        alert(`❌ No se puede colocar aquí con el dado ${caraDado}`);
        return;
      }
    }
  } else {
    console.log('✅ Yo lancé el dado, sin restricciones de dado');
  }
  
  // 2. Validar reglas del recinto
  if (!validarRecinto(nombreRecinto, tipoFigura, tablero)) {
    alert(`❌ No puedes colocar esta figura en ${nombreRecinto} (reglas del recinto)`);
    return;
  }
  
  console.log('✅ Todas las validaciones pasadas, colocando figura...');
  
  // Añadir figura visualmente
  const imgFigura = document.createElement('img');
  imgFigura.src = `assets/Fichas/${tipoFigura}.png`;
  imgFigura.alt = tipoFigura;
  imgFigura.dataset.figura = tipoFigura;
  recinto.appendChild(imgFigura);

  // Remover de la mano
  if (elementoHTML) {
    elementoHTML.remove();
    document.getElementById('contadorMano').textContent = parseInt(document.getElementById('contadorMano').textContent) - 1;
  }

  // Guardar en servidor
  await guardarMovimiento(nombreRecinto, tipoFigura);
}

async function guardarMovimiento(recinto, figura) {
  try {
    const response = await fetch('index.php?ruta=colocarFigura', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ recinto, figura })
    });

    const data = await response.json();

    if (!data.success) {
      console.error('Error:', data.error);
      alert('Error: ' + data.error);
      location.reload();
    } else {
      console.log('✅ Figura guardada en servidor');
      yaColoque = true;
      bloquearFiguras();
    }
  } catch (error) {
    console.error('❌ Error:', error);
    alert('Error de conexión');
    location.reload();
  }
}

    // ========== SINCRONIZACIÓN ==========

    async function actualizarTableros() {
      try {
        const response = await fetch('index.php?ruta=obtenerColocaciones');
        const data = await response.json();

        if (data.success) {
          JUGADORES.forEach(jugador => {
            if (jugador === USUARIO_ACTUAL) return;

            const colocaciones = data.tableros[jugador] || [];
            const estadoNuevo = JSON.stringify(colocaciones);
            const estadoPrevio = estadoTableros[jugador] || '';

            if (estadoNuevo !== estadoPrevio) {
              actualizarTableroVisual(jugador, colocaciones);
              estadoTableros[jugador] = estadoNuevo;
            }
          });
        }
      } catch (error) {
        console.error('❌ Error:', error);
      }
    }

    function actualizarTableroVisual(jugador, colocaciones) {
      const tableroElement = document.querySelector(`[data-jugador="${jugador}"]`);
      if (!tableroElement) return;

      tableroElement.querySelectorAll('.recinto img').forEach(img => img.remove());

      colocaciones.forEach(colocacion => {
        const recinto = tableroElement.querySelector(`[data-recinto="${colocacion.recinto}"]`);
        if (recinto) {
          const img = document.createElement('img');
          img.src = `assets/Fichas/${colocacion.figura}.png`;
          img.alt = colocacion.figura;
          img.dataset.figura = colocacion.figura;
          recinto.appendChild(img);
        }
      });
    }

    function iniciarPolling() {
      actualizarTableros();
      actualizarEstadoTurno();
      
      pollingInterval = setInterval(actualizarTableros, 3000);
      pollingTurnoInterval = setInterval(actualizarEstadoTurno, 2000);
    }

    function detenerPolling() {
      if (pollingInterval) clearInterval(pollingInterval);
      if (pollingTurnoInterval) clearInterval(pollingTurnoInterval);
    }

    // ========== INICIALIZACIÓN ==========
window.addEventListener('load', function() {
  console.log('🚀 Iniciando aplicación...');
  configurarEventosRecintos(); // ✅ Configurar recintos una sola vez
  iniciarPolling();
  console.log('✅ Aplicación iniciada');
});

window.addEventListener('beforeunload', detenerPolling);

document.addEventListener('visibilitychange', function() {
  if (!document.hidden) {
    actualizarTableros();
    actualizarEstadoTurno();
  }
});
  </script>
</body>
</html>