const uploadForm = document.querySelector('.upload-form');

if (uploadForm) {
    const fileInputs = uploadForm.querySelectorAll('input[type="file"][data-slot]');

    const validateInput = (input) => {
        const slot = Number(input.dataset.slot || '0');
        const max = Number(input.dataset.max || '0');
        const existing = Number(input.dataset.existing || '0');
        const selected = input.files ? input.files.length : 0;

        if (selected === 0) {
            return true;
        }

        if ((selected + existing) > max) {
            alert(`Casilla ${slot}: puedes tener máximo ${max} archivo(s). Ya hay ${existing} y seleccionaste ${selected}.`);
            input.value = '';
            return false;
        }

        return true;
    };

    fileInputs.forEach((input) => {
        input.addEventListener('change', () => {
            validateInput(input);
        });
    });

    uploadForm.addEventListener('submit', (event) => {
        for (const input of fileInputs) {
            if (!validateInput(input)) {
                event.preventDefault();
                break;
            }
        }
    });
}

