/**
 * KiddieCare Legacy-Compatible Helpers (App.js)
 */
(function (global) {
    'use strict';

    global.formatMoney = function (val) {
        const num = Math.round(Number(val) || 0);
        return num.toLocaleString('vi-VN') + 'đ';
    };

    global.kcApi = function (url, payload) {
        return global.kcPost(url, payload);
    };

    global.toggleSidebar = function () {
        const sidebar = document.getElementById('kc-sidebar');
        const backdrop = document.getElementById('kc-sidebar-backdrop');
        if (!sidebar) return;
        sidebar.classList.toggle('-translate-x-full');
        if (backdrop) {
            backdrop.classList.toggle('hidden');
        }
    };
})(window);
