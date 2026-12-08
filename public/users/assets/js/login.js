document.addEventListener('DOMContentLoaded', function () {
  const loginTab = document.getElementById('loginTab');
  const registerTab = document.getElementById('registerTab');
  const loginForm = document.getElementById('login-form');
  const registerForm = document.getElementById('register-form');

  function showForm(formId) {
    if (formId === 'login-form') {
      loginForm.classList.remove('hidden');
      registerForm.classList.add('hidden');
      loginTab.classList.add('active');
      registerTab.classList.remove('active');
    } else {
      registerForm.classList.remove('hidden');
      loginForm.classList.add('hidden');
      registerTab.classList.add('active');
      loginTab.classList.remove('active');
    }
  }

  loginTab.addEventListener('click', function () {
    showForm('login-form');
  });

  registerTab.addEventListener('click', function () {
    showForm('register-form');
  });

  // Basic form submission handling (for demonstration)
  // loginForm.addEventListener('submit', function (e) {
  //   e.preventDefault();
  //   const emailPhone = document.getElementById('login_email_phone').value;
  //   const password = document.getElementById('login_password').value;

  //   if (emailPhone && password) {
  //     alert('Đăng nhập thành công! (Demo)');
  //     console.log('Login attempt:', { emailPhone, password });
  //     // In a real app, send data to server for authentication
  //     // window.location.href = '/ho-so-nguoi-dung.html'; // Redirect to profile page
  //   } else {
  //     alert('Vui lòng nhập đầy đủ email/số điện thoại và mật khẩu.');
  //   }
  // });

  // registerForm.addEventListener('submit', function (e) {
  //   e.preventDefault();
  //   const firstName = document.getElementById('register_first_name').value;
  //   const lastName = document.getElementById('register_last_name').value;
  //   const emailPhone = document.getElementById('register_email_phone').value;
  //   const password = document.getElementById('register_password').value;
  //   const confirmPassword = document.getElementById('register_confirm_password').value;

  //   if (!fullName || !emailPhone || !password || !confirmPassword) {
  //     alert('Vui lòng điền đầy đủ thông tin đăng ký.');
  //     return;
  //   }
  //   if (password !== confirmPassword) {
  //     alert('Mật khẩu xác nhận không khớp.');
  //     return;
  //   }
  //   if (password.length < 6) {
  //     alert('Mật khẩu phải có ít nhất 6 ký tự.');
  //     return;
  //   }
  //   if (!/[a-zA-Z]/.test(password)) {
  //     alert('Mật khẩu phải chứa ít nhất một chữ cái.');
  //     return;
  //   }
  //   if (!/[0-9]/.test(password)) {
  //     alert('Mật khẩu phải chứa ít nhất một số.');
  //     return;
  //   }
  //   if (!/[!@#$%^&*(),.?":{}|<>]/.test(password)) {
  //     alert('Mật khẩu phải chứa ít nhất một ký tự đặc biệt.');
  //     return;
  //   }
  //   if (firstName.split(' ').length < 2) {
  //     alert('Vui lòng nhập đầy đủ tên.');
  //     return;
  //   }

  //   alert('Đăng ký thành công! Vui lòng đăng nhập. (Demo)');
  //   console.log('Registration attempt:', { firstName, lastName, emailPhone, password });
  //   // In a real app, send data to server for registration
  //   showForm('login-form'); // Switch to login form after successful registration
  // });

  // Ensure the login form is shown by default on page load
  showForm('login-form');
});