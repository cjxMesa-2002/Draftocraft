let ultimosJugadores = [];
let pollingInterval;

// Función para actualizar la lista de jugadores
function actualizarJugadores() {
  fetch('index.php?ruta=obtenerJugadores')
    .then(response => response.json())
    .then(data => {

      // Actualizar indicador de conexión
      document.getElementById('estadoConexion').classList.remove('bg-danger');
      document.getElementById('estadoConexion').classList.add('bg-success');
      document.getElementById('estadoConexion').textContent = '● Conectado';

      // Si la partida comenzó, redirigir
      if (data.estado === 'jugando') {
        mostrarMensajeInicio();
        setTimeout(() => {
          window.location.href = 'index.php?ruta=tableroOnline';
        }, 1500);
        return;
      }

      const jugadores = data.jugadores || [];
      const creador = data.creador;

      // Actualizar contador
      document.getElementById('contadorJugadores').textContent = jugadores.length;

      // Solo actualizar si hay cambios
      const jugadoresActuales = jugadores.map(j => j.apodo).join(',');
      const jugadoresPrevios = ultimosJugadores.join(',');

      if (jugadoresActuales !== jugadoresPrevios) {
        ultimosJugadores = jugadores.map(j => j.apodo);

        const lista = document.getElementById('listaJugadores');
        lista.innerHTML = '';

        if (jugadores.length === 0) {
          lista.innerHTML = '<li class="list-group-item text-center text-muted">No hay jugadores</li>';
          return;
        }

        jugadores.forEach((jugador) => {
          const li = document.createElement('li');
          li.className = 'list-group-item d-flex justify-content-between align-items-center jugador-item';

          const nombreDiv = document.createElement('div');
          nombreDiv.className = 'd-flex align-items-center gap-2';

          const nombre = document.createElement('span');
          nombre.className = 'fw-bold';
          nombre.textContent = jugador.apodo;
          nombreDiv.appendChild(nombre);

          // Badge de creador
          if (jugador.apodo === creador) {
            const badgeCreador = document.createElement('span');
            badgeCreador.className = 'badge badge-creador';
            badgeCreador.textContent = '👑 Anfitrión';
            nombreDiv.appendChild(badgeCreador);
          }

          // Badge de online
          const badgeOnline = document.createElement('span');
          badgeOnline.className = 'badge badge-online';
          badgeOnline.textContent = '●';
          nombreDiv.appendChild(badgeOnline);

          li.appendChild(nombreDiv);

          // Botón eliminar (solo para creador y no a sí mismo)
          if (esCreador && jugador.apodo !== usuarioActual) {
            const btnEliminar = document.createElement('button');
            btnEliminar.onclick = () => expulsarJugador(jugador.apodo);
            btnEliminar.className = 'btn btn-outline-danger btn-sm';
            btnEliminar.innerHTML = '✕';
            btnEliminar.title = 'Expulsar jugador';
            li.appendChild(btnEliminar);
          }

          lista.appendChild(li);
        });

        // Habilitar/deshabilitar botón de inicio
        if (esCreador) {
          const btnIniciar = document.getElementById('btnIniciar');         
          btnIniciar.disabled = jugadores.length < 2;
          const textoBoton = jugadores.length < 2 ? '🎮 Se necesitan al menos 2 jugadores' : '🎮 Iniciar Partida';
          btnIniciar.innerHTML = textoBoton;
        }
      }
    })
    .catch(error => {
      console.error('Error en polling:', error);
      // Marcar como desconectado
      document.getElementById('estadoConexion').classList.remove('bg-success');
      document.getElementById('estadoConexion').classList.add('bg-danger');
      document.getElementById('estadoConexion').textContent = '● Desconectado';
      document.getElementById('ultimaActualizacion').textContent = 'Intentando reconectar...';
    });
}

// Función para expulsar jugador
function expulsarJugador(apodo) {
  if (confirm(`¿Expulsar a ${apodo} de la sala?`)) {
    window.location.href = `index.php?ruta=eliminarJugadorOnline&jugador=${encodeURIComponent(apodo)}`;
  }
}

// Función para mostrar mensaje de inicio
function mostrarMensajeInicio() {
  detenerPolling();
  const lista = document.getElementById('listaJugadores');
  lista.innerHTML = `
        <li class="list-group-item text-center text-success">
          <div class="spinner-border spinner-border-sm me-2" role="status"></div>
          <strong>¡La partida está comenzando!</strong>
        </li>
      `;
}

function iniciarPolling() {
  actualizarJugadores(); 
  pollingInterval = setInterval(actualizarJugadores, 5000);
}

function detenerPolling() {
  if (pollingInterval) {
    clearInterval(pollingInterval);
  }
}

function iniciarPartida() {
  if (confirm('¿Iniciar la partida? Los jugadores no podrán unirse después.')) {
    const btnIniciar = document.getElementById('btnIniciar');
    btnIniciar.disabled = true;
    btnIniciar.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span> Iniciando...';

    detenerPolling();
    window.location.href = 'index.php?ruta=iniciarPartidaOnline';
  }
}

function salirSala() {
  if (confirm('¿Seguro que quieres salir de la sala?')) {
    detenerPolling();
    window.location.href = `index.php?ruta=eliminarJugadorOnline&jugador=${encodeURIComponent(usuarioActual)}`;
  }
}

window.addEventListener('load', iniciarPolling);

window.addEventListener('beforeunload', detenerPolling);

// Reconectar si la pestaña vuelve a estar visible
document.addEventListener('visibilitychange', function () {
  if (!document.hidden) {
    actualizarJugadores();
  }
});