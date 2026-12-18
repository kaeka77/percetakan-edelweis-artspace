const copyButton = document.querySelector('#copy-message');
const message = document.querySelector('#whatsapp-message');
const status = document.querySelector('#copy-status');

if (navigator.clipboard) {
    copyButton.hidden = false;

    copyButton.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(message.value);
            status.textContent = 'Pesan disalin.';
        } catch {
            message.focus();
            message.select();
            status.textContent = 'Tekan Ctrl+C atau gunakan menu Salin.';
        }
    });
}