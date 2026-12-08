(function (script) {
    try {
        if (window.localStorage.getItem('ds:announcement-dismissed') === script.dataset.announcementBoot) {
            document.documentElement.setAttribute('data-announcement-dismissed', '');
        }
    } catch (error) {
        // Depolama kapalıysa duyuru görünür kalır.
    }
})(document.currentScript);
