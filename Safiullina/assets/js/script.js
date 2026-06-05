// МАСКА ТЕЛЕФОНА
let phone = document.getElementById('phoneInput');
if (phone) {
    phone.addEventListener('input', function(e) {
        let x = this.value.replace(/\D/g, '').match(/(\d{0,1})(\d{0,3})(\d{0,3})(\d{0,2})(\d{0,2})/);
        if (x) {
            this.value = (x[2] ? '+' + x[1] + ' (' + x[2] : '') +
                         (x[3] ? ') ' + x[3] : '') +
                         (x[4] ? '-' + x[4] : '') +
                         (x[5] ? '-' + x[5] : '');
        }
    });
}

// МАСКА ДАТЫ
let date = document.getElementById('dateInput');
if (date) {
    date.addEventListener('input', function(e) {
        let x = this.value.replace(/\D/g, '').match(/(\d{0,2})(\d{0,2})(\d{0,4})/);
        if (x) {
            this.value = (x[1] ? x[1] : '') +
                         (x[2] ? '.' + x[2] : '') +
                         (x[3] ? '.' + x[3] : '');
        }
    });
}

// РЕГИСТРАЦИЯ
let regForm = document.getElementById('registerForm');
if (regForm) {
    regForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        let fd = new FormData(regForm);
        let login = fd.get('login');
        let pass = fd.get('password');
        let ok = true;
        
        if (!/^[a-zA-Z0-9]{6,}$/.test(login)) {
            document.getElementById('loginError').innerHTML = 'Логин: латиница+цифры, мин 6';
            document.getElementById('loginError').classList.add('animate-shake');
            ok = false;
        }
        if (pass.length < 8) {
            document.getElementById('passwordError').innerHTML = 'Пароль мин 8 символов';
            document.getElementById('passwordError').classList.add('animate-shake');
            ok = false;
        }
        if (!ok) return;
        
        let res = await fetch('register.php', {method: 'POST', body: fd});
        let data = await res.json();
        let msg = document.getElementById('msg');
        
        if (data.success) {
            msg.innerHTML = '<div class="alert alert-success animate-pulse">Успешно</div>';
            setTimeout(() => location.href = 'login.html', 1500);
        } else {
            msg.innerHTML = '<div class="alert alert-danger animate-shake"> Ошибка! ' + data.error + '</div>';
        }
    });
}

// ВХОД
let loginForm = document.getElementById('loginForm');
if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        let fd = new FormData(loginForm);
        let res = await fetch('login.php', {method: 'POST', body: fd});
        let data = await res.json();
        let msg = document.getElementById('msg');
        
        if (data.success) {
            msg.innerHTML = '<div class="alert alert-success animate-pulse">Вход выполнен...</div>';
            setTimeout(() => {
                location.href = data.role == 'admin' ? 'admin.php' : 'profile.php';
            }, 1000);
        } else {
            msg.innerHTML = '<div class="alert alert-danger animate-shake"> Ошибка! ' + data.error + '</div>';
        }
    });
}

// ЗАГРУЗКА ЗАЛОВ
let hallSelect = document.getElementById('hallSelect');
if (hallSelect) {
    fetch('booking.php?action=get_halls')
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                hallSelect.innerHTML = '<option value="">Выберите зал</option>';
                d.halls.forEach(h => {
                    hallSelect.innerHTML += '<option value="' + h.id + '">' + h.name + ' (' + h.type + ')</option>';
                });
            }
        });
}

// СОЗДАНИЕ ЗАЯВКИ
let bookForm = document.getElementById('bookingForm');
if (bookForm) {
    bookForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        let fd = new FormData(bookForm);
        let res = await fetch('booking.php', {method: 'POST', body: fd});
        let data = await res.json();
        let msg = document.getElementById('msg');
        
        if (data.success) {
            msg.innerHTML = '<div class="alert alert-success animate-pulse"> Заявка отправлена!</div>';
            setTimeout(() => location.href = 'profile.php', 1500);
        } else {
            msg.innerHTML = '<div class="alert alert-danger animate-shake"> Ошибка! ' + data.error + '</div>';
        }
    });
}

// ОТЗЫВЫ ЧЕРЕЗ МОДАЛЬНОЕ ОКНО
let modalElement = document.getElementById('reviewModal');
let reviewModal = null;

if (modalElement) {
    reviewModal = new bootstrap.Modal(modalElement, {});
}

document.querySelectorAll('.review-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('reviewId').value = btn.dataset.id;
        document.getElementById('reviewHall').innerText = btn.dataset.hall;
        if (reviewModal) reviewModal.show();
    });
});

let submitReview = document.getElementById('submitReview');
if (submitReview) {
    submitReview.addEventListener('click', async () => {
        let fd = new FormData();
        fd.append('booking_id', document.getElementById('reviewId').value);
        fd.append('rating', document.getElementById('reviewRating').value);
        fd.append('comment', document.getElementById('reviewComment').value);
        
        let res = await fetch('add_review.php', {method: 'POST', body: fd});
        let data = await res.json();
        
        if (data.success) {
            if (reviewModal) reviewModal.hide();
            location.reload();
        } else {
            alert('Ошибка: ' + data.error);
        }
    });
}