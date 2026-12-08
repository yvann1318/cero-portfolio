document.addEventListener('DOMContentLoaded', () => {
    const select = document.querySelector('[data-country-select]');
    const display = document.querySelector('[data-country-display]');

    if (!select || !display) {
        return;
    }

    const flagImg = document.createElement('img');
    flagImg.className = 'flag-icon';
    flagImg.alt = '';

    const codeText = document.createElement('span');

    display.append(flagImg, codeText);

    const updateDisplay = () => {
        const option = select.options[select.selectedIndex];
        const flag = option.dataset.flag ?? '';
        flagImg.src = `/assets/images/flags/${flag}.svg`;
        codeText.textContent = ` ${option.value}`;
    };

    select.addEventListener('change', updateDisplay);
    updateDisplay();
});
