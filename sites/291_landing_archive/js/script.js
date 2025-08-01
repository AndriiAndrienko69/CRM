// Запобігаємо перезавантаженню сторінки при натисканні кнопки "Назад"
window.history.pushState(null, null, window.location.href);
window.addEventListener('popstate', function (event) {
    window.location.reload();
});