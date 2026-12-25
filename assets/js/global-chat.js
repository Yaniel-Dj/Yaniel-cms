(() => {
  'use strict';

  const root = document.querySelector('[data-global-chat]');
  if (!root) return;

  const feed = root.querySelector('[data-chat-feed]');
  const connection = root.querySelector('[data-chat-connection]');
  const connectionLabel = root.querySelector('[data-chat-connection-label]');
  const count = root.querySelector('[data-chat-count]');
  const dataUrl = root.dataset.dataUrl || '/chat-global/datos';
  let busy = false;
  let hasRenderedMessages = false;

  const makeEmpty = (title, description) => {
    const box = document.createElement('div');
    box.className = 'global-chat-empty';
    const symbol = document.createElement('span');
    symbol.setAttribute('aria-hidden', 'true');
    symbol.textContent = '✧';
    const heading = document.createElement('strong');
    heading.textContent = title;
    const paragraph = document.createElement('p');
    paragraph.textContent = description;
    box.append(symbol, heading, paragraph);
    return box;
  };

  const renderMessages = (messages, schemaReady) => {
    if (!feed) return;
    const wasNearBottom = feed.scrollHeight - feed.clientHeight - feed.scrollTop < 80;
    const previousScrollTop = feed.scrollTop;
    const fragment = document.createDocumentFragment();

    if (!Array.isArray(messages) || messages.length === 0) {
      fragment.append(makeEmpty(
        schemaReady ? 'Todavía no hay mensajes capturados.' : 'Esperando la conexión con el reino.',
        schemaReady
          ? 'Cuando alguien escriba en el canal Global del juego, aparecerá aquí.'
          : 'Los mensajes aparecerán cuando el puente de Eluna esté activo.'
      ));
    } else {
      messages.forEach((message) => {
        const article = document.createElement('article');
        article.className = 'global-chat-message';
        article.dataset.messageId = String(message.id || '');

        const meta = document.createElement('div');
        meta.className = 'global-chat-message-meta';

        const character = document.createElement('strong');
        character.textContent = String(message.characterName || 'Personaje');

        const time = document.createElement('span');
        const createdAt = String(message.createdAt || '');
        time.textContent = createdAt.length >= 19 ? createdAt.slice(11, 19) : '';

        const body = document.createElement('p');
        body.textContent = String(message.message || '');

        meta.append(character, time);
        article.append(meta, body);
        fragment.append(article);
      });
    }

    feed.replaceChildren(fragment);

    // Start at the newest messages, then only auto-follow while the reader
    // was already near the bottom. Scrolling up to read history stays put.
    if (!hasRenderedMessages || wasNearBottom) {
      feed.scrollTop = feed.scrollHeight;
    } else {
      feed.scrollTop = previousScrollTop;
    }
    hasRenderedMessages = true;

    if (count) count.textContent = String(Array.isArray(messages) ? messages.length : 0);
  };

  const updateConnection = (online, schemaReady) => {
    if (!connection || !connectionLabel) return;
    connection.classList.toggle('is-online', Boolean(online));
    connection.classList.toggle('is-offline', !online);
    connectionLabel.textContent = online
      ? 'SERVIDOR CONECTADO'
      : (schemaReady ? 'PUENTE DESCONECTADO' : 'PUENTE SIN CONFIGURAR');
  };

  const refresh = async () => {
    if (busy) return;
    busy = true;

    try {
      const response = await fetch(dataUrl, {
        method: 'GET',
        cache: 'no-store',
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
      });
      if (!response.ok) throw new Error('No se pudo actualizar el chat.');

      const payload = await response.json();
      if (!payload || payload.ok !== true) throw new Error('Respuesta no válida del chat.');

      updateConnection(payload.bridgeOnline, payload.schemaReady);
      renderMessages(payload.messages, payload.schemaReady);
    } catch (error) {
      if (connection && connectionLabel) {
        connection.classList.remove('is-online');
        connection.classList.add('is-offline');
        connectionLabel.textContent = 'SIN ACTUALIZACIÓN';
      }
    } finally {
      busy = false;
    }
  };

  refresh();
  window.setInterval(refresh, 4000);
})();
