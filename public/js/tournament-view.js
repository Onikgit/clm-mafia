// Получаем ID турнира из URL
const getTournamentId = () => {
    const path = window.location.pathname;
    const match = path.match(/\/tournaments\/(\d+)/);
    return match ? match[1] : null;
};

// Ключ для localStorage
const getStorageKey = () => {
    const tournamentId = getTournamentId();
    return tournamentId ? `tournament_${tournamentId}_active_tab` : null;
};

// Восстановление активной вкладки при загрузке
document.addEventListener('DOMContentLoaded', function() {
    const storageKey = getStorageKey();
    if (!storageKey) return;

    const savedTab = localStorage.getItem(storageKey);

    if (savedTab) {
        // Убираем активность со всех вкладок
        document.querySelectorAll('.sidebar-menu-item.active').forEach(el => {
            el.classList.remove('active');
        });

        // Активируем сохраненную вкладку
        const savedMenuItem = document.querySelector(`.sidebar-menu-item[data-action="${savedTab}"]`);
        if (savedMenuItem) {
            savedMenuItem.classList.add('active');
            sidebarMenuSelect(savedTab);
        }
    }
});

document.querySelectorAll('.sidebar-menu-item').forEach(item => {
    item.addEventListener('click', function() {
        document.querySelectorAll('.sidebar-menu-item.active').forEach(el => {
            el.classList.remove('active');
        });
        item.classList.add('active');

        const action = this.dataset.action;
        sidebarMenuSelect(action);

        // Сохраняем выбранную вкладку в localStorage
        const storageKey = getStorageKey();
        if (storageKey) {
            localStorage.setItem(storageKey, action);
        }
    });
});

function sidebarMenuSelect(action) {
    $hide = document.querySelectorAll('div.data-wrapper:not(.hidden)')
    $hide.forEach(div => {
        div.classList.add('hidden')
    });

    const targetElement = document.querySelector('div#tournament-' + action + '-data');
    if (targetElement) {
        targetElement.classList.remove('hidden');
    }
}

function deleteCouple(el) {
    const form = el.closest('form');
    rows = form.querySelectorAll('.flex-row');
    if (rows.length > 1) {
        el.closest('.flex-row').remove();
    } else {
        el.closest('.flex-row').querySelectorAll('input').forEach(input => input.value = '');
        showToast('All player pairs has been cleared!')
    }
}
// function addCouple() {
//     const form = document.querySelector('form#couples-form');
//     last = form.querySelector('.flex-row:last-of-type');
//     const deepClone = last.content.cloneNode(true);
//     form.add(deepClone);
//
// }

function addCouple() {
    const form = document.querySelector('form#couples-form');

    // Get all couple rows (excluding the button row)
    const coupleRows = form.querySelectorAll('.flex-row.gap-05');
    const lastCouple = coupleRows[coupleRows.length - 1];

    // Clone the couple row
    const newCouple = lastCouple.cloneNode(true);

    // Clear the values in the new clone
    const hiddenInputs = newCouple.querySelectorAll('input[type="hidden"]');
    const textInputs = newCouple.querySelectorAll('input[type="text"]');

    hiddenInputs.forEach(input => input.value = '');
    textInputs.forEach(input => input.value = '');

    // Update the index in the name attributes
    const newIndex = coupleRows.length + 1;
    hiddenInputs.forEach(input => {
        input.name = input.name.replace(/couples\[\d+\]/, `couples[${newIndex}]`);
    });

    // Insert before the button row (last .flex-row)
    const buttonRow = form.querySelector('button.hidden[type="submit"]');
    form.insertBefore(newCouple, buttonRow);

    // el.closest('.flex-row').querySelectorAll('input').forEach(input => input.value = '');

    // Reinitialize Alpine.js on the new elements
    Alpine.initTree(newCouple);

    newCouple.closest('.flex-row').querySelectorAll('input').forEach(input => input.value = '');
}
