(function () {
    document.addEventListener('click', function (event) {
        var link = event.target.closest('a[data-method="post"]');
        if (!link) {
            return;
        }
        event.preventDefault();
        if (link.dataset.confirm && !window.confirm(link.dataset.confirm)) {
            return;
        }
        var form = document.createElement('form');
        form.method = 'post';
        form.action = link.href;
        var token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_csrf';
        token.value = document.body.dataset.csrfToken || '';
        form.appendChild(token);
        document.body.appendChild(form);
        form.submit();
    });
})();
