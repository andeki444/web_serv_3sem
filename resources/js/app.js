import './bootstrap';
import { createApp } from 'vue';
import ArticleNotification from './components/ArticleNotification.vue';

// ЛАБА 11: показываем уведомление о статье через Vue-компонент.
createApp(ArticleNotification).mount('#article-notification');

// HW4: спрашиваем подтверждение перед удалением комментария.
document.addEventListener('submit', (event) => {
    if (event.target instanceof HTMLFormElement
        && event.target.matches('[data-confirm-delete]')
        && !window.confirm(event.target.dataset.confirmMessage || 'Удалить этот комментарий?')) {
        event.preventDefault();
    }
});
