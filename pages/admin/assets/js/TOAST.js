function showToast(msg, type = 'success') {
    const toastEl = document.getElementById('Toast');
    const toastMsg = document.getElementById('ToastMsg');
    const progress = toastEl.querySelector('.toast-progress');
    const iconSpan = toastEl.querySelector('span.me-2');
    const icon = iconSpan.querySelector('i');

    toastMsg.textContent = msg;

    if (type === 'success') {
        iconSpan.style.background = '#22c55e';
        icon.className = 'fa fa-check';
        icon.style.color = '#fff';
        progress.style.background = '#22c55e';
    } else {
        iconSpan.style.background = '#ef4444';
        icon.className = 'fa fa-times';
        icon.style.color = '#fff';
        progress.style.background = '#ef4444';
    }

    progress.style.width = '100%';
    setTimeout(() => { progress.style.transition = 'none'; progress.style.width = '100%'; }, 10);
    setTimeout(() => { progress.style.transition = 'width 1.6s linear'; progress.style.width = '0%'; }, 20);

    const toast = new bootstrap.Toast(toastEl, { delay: 1600 });
    toast.show();
}