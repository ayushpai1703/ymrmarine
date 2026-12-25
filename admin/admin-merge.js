(() => {
  const token = document.querySelector('meta[name="csrf-token"]').content;
  const send = window.fetch.bind(window);
  window.fetch = (input, init = {}) => {
    const req = input instanceof Request ? input : null;
    const url = new URL(req ? req.url : input, document.baseURI);
    if (url.origin === location.origin && (init.method || req?.method || 'GET').toUpperCase() === 'POST') {
      const headers = new Headers(init.headers || req?.headers);
      if (!headers.has('X-CSRF-Token')) headers.set('X-CSRF-Token',token);
      init = {...init, headers};
    }
    return send(input,init);
  };
  document.addEventListener('DOMContentLoaded', () => {
    const field = document.querySelector('input[name="current_password"]');
    if (field) {
      field.id = 'password';
      if (location.hash === '#password') field.focus();
    }
  });
})();
