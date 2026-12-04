/**
 * Модуль интеграции веб-приложения с нативным Android-контейнером.
 * Реализовано строго по функциональным требованиям FR-301 и контрактам моста.
 */

(function() {
    console.log("[HybridCore] Инициализация моста...");

    // 1. Определение гибридного режима (SC-502)
    const isHybridMode = typeof window.AndroidBridge !== 'undefined';

    if (isHybridMode) {
        document.addEventListener("DOMContentLoaded", function() {
            // Добавляем класс на body для CSS-адаптации интерфейса
            document.body.classList.add("hybrid-mode");
            console.log("[HybridCore] Активирован гибридный режим Android");
        });
    }

    // 2. Глобальный колбэк обновления FCM токена (FR-301, FR-302)
    window.onFcmTokenUpdated = function(token) {
        console.log("[HybridCore] Получен новый FCM токен из Android:", token);

        fetch("/api/update_user_fcm_token.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                userId: "1",
                fcm_token: token
            })
        })
        .then(response => response.json())
        .then(data => {
            console.log("[HybridCore] Ответ сервера по синхронизации токена:", data);
        })
        .catch(error => {
            console.error("[HybridCore] Ошибка синхронизации токена:", error);
        });
    };

    // 3. Глобальный колбэк выбора изображения
    window.onImageSelected = function(base64Data, mimeType) {
        console.log("[HybridCore] Изображение получено из нативной галереи, тип:", mimeType);
        const event = new CustomEvent("hybrid:imageSelected", {
            detail: { data: base64Data, type: mimeType }
        });
        window.dispatchEvent(event);
    };

    // 4. Помощник для уведомления Android об активном чате
    window.updateAndroidActiveChat = function(chatId) {
        if (isHybridMode && typeof window.AndroidBridge.setActiveChat === 'function') {
            window.AndroidBridge.setActiveChat(JSON.stringify({
                activeChatId: chatId
            }));
            console.log("[HybridCore] Контекст чата передан в Android:", chatId);
        }
    };

    // 5. Помощник вызова нативного экрана деталей группы (group-bridge-contract.md)
    window.openNativeGroupDetails = function(groupId) {
        if (isHybridMode && typeof window.AndroidBridge.openGroupDetails === 'function') {
            window.AndroidBridge.openGroupDetails(parseInt(groupId, 10));
            return true;
        }
        return false;
    };

    // 6. Глобальный фильтр городов (FR-1301, FR-1303)
    window.initCityFilter = function(selectId) {
        const select = document.getElementById(selectId);
        if (!select) return;

        fetch('/api/get_cities.php')
            .then(res => res.json())
            .then(cities => {
                if (Array.isArray(cities)) {
                    const currentCity = localStorage.getItem('namahatta_selected_city') || "";
                    select.innerHTML = '<option value="">Все города</option>' +
                        cities.map(c => `<option value="${c}" ${c === currentCity ? 'selected' : ''}>${c}</option>`).join('');
                }
            })
            .catch(e => {});

        select.addEventListener('change', function() {
            localStorage.setItem('namahatta_selected_city', this.value);
            window.location.reload();
        });
    };

    // Автоматическая подстановка города в fetch запросы (Helper)
    window.getCityParam = function() {
        const city = localStorage.getItem('namahatta_selected_city');
        return city ? `&city=${encodeURIComponent(city)}` : "";
    };

})();
