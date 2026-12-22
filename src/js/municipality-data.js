(() => {
    const mode = document.getElementById('municipality-import-mode');
    if (!mode) return;
    const options = document.querySelectorAll('#municipality-upload [data-mode]');
    const note = document.querySelector('#municipality-upload .municipality-mode-note');
    const descriptions = {
        merge: 'Merge inserts new records, updates matched records, and keeps records missing from this upload.',
        replace_selected: 'Only checked municipalities can lose records missing from their replacement worksheets.',
        replace_all: 'The entire active municipality dataset can lose records missing from this finalized workbook.'
    };
    const update = () => {
        options.forEach((element) => {
            element.hidden = element.dataset.mode !== mode.value;
            element.querySelectorAll('input').forEach((input) => { input.disabled = element.hidden; });
        });
        if (note) note.textContent = descriptions[mode.value] || descriptions.merge;
    };
    mode.addEventListener('change', update);
    update();
})();
