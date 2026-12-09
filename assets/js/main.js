/**
 * Smart House & Mess Management System - Main JS with Desktop & Mobile Sidebar Collapse
 */

document.addEventListener('DOMContentLoaded', function() {
    // Mobile & Desktop Sidebar & Overlay Toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    function toggleSidebar() {
        if (window.innerWidth < 992) {
            if (sidebar) sidebar.classList.toggle('show');
            if (overlay) overlay.classList.toggle('show');
        } else {
            document.body.classList.toggle('sidebar-collapsed');
        }
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', toggleSidebar);
    }

    if (overlay) {
        overlay.addEventListener('click', toggleSidebar);
    }

    // Dark Mode Toggle
    const darkModeToggle = document.getElementById('darkModeToggle');
    const isDarkMode = localStorage.getItem('theme') === 'dark';

    if (isDarkMode) {
        document.body.classList.add('dark-mode');
        if (darkModeToggle) darkModeToggle.checked = true;
    }

    if (darkModeToggle) {
        darkModeToggle.addEventListener('change', function() {
            if (this.checked) {
                document.body.classList.add('dark-mode');
                localStorage.setItem('theme', 'dark');
            } else {
                document.body.classList.remove('dark-mode');
                localStorage.setItem('theme', 'light');
            }
        });
    }
});

// Helper for AJAX Form Submissions with SweetAlert2
function handleAjaxForm(formId, successCallback) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn ? submitBtn.innerHTML : '';

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> প্রক্রিয়াকরণ হচ্ছে...';
        }

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }

            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'সফল!',
                    text: data.message || 'কাজটি সফলভাবে সম্পন্ন হয়েছে।',
                    confirmButtonText: 'ঠিক আছে'
                }).then(() => {
                    if (typeof successCallback === 'function') {
                        successCallback(data);
                    } else if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        window.location.reload();
                    }
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'ত্রুটি!',
                    text: data.message || 'কোনো সমস্যা হয়েছে, পুনরায় চেষ্টা করুন।',
                    confirmButtonText: 'ঠিক আছে'
                });
            }
        })
        .catch(error => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
            Swal.fire({
                icon: 'error',
                title: 'সার্ভার ত্রুটি!',
                text: 'সার্ভারের সাথে যোগাযোগ করা সম্ভব হচ্ছে না।',
                confirmButtonText: 'ঠিক আছে'
            });
        });
    });
}

// Confirmation Action Helper (Delete / Cancel / Lock)
function confirmAction(url, message, data = {}) {
    Swal.fire({
        title: 'আপনি কি নিশ্চিত?',
        text: message || 'এই প্রক্রিয়াটি পরিচালনা করতে চান?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'হ্যাঁ, নিশ্চিত!',
        cancelButtonText: 'বাতিল'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            for (const key in data) {
                formData.append(key, data[key]);
            }

            fetch(url, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(resData => {
                if (resData.success) {
                    Swal.fire('সফল!', resData.message, 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('ত্রুটি!', resData.message, 'error');
                }
            })
            .catch(() => {
                Swal.fire('ত্রুটি!', 'সার্ভারে সমস্যা হয়েছে।', 'error');
            });
        }
    });
}
