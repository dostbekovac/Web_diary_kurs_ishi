</div><!-- /.container -->
</main><!-- /.main-content -->

<script>
function checkPasswordStrength(password) {
    const reqs = {
        'req-length':  password.length >= 8,
        'req-upper':   /[A-Z]/.test(password),
        'req-lower':   /[a-z]/.test(password),
        'req-number':  /[0-9]/.test(password),
        'req-special': /[\W_]/.test(password),
    };

    const icons = {
        'req-length':  'Kamida 8 ta belgi',
        'req-upper':   'Kamida 1 ta katta harf (A-Z)',
        'req-lower':   'Kamida 1 ta kichik harf (a-z)',
        'req-number':  'Kamida 1 ta raqam (0-9)',
        'req-special': 'Kamida 1 ta maxsus belgi (!@#$%)',
    };

    for (const [id, valid] of Object.entries(reqs)) {
        const el = document.getElementById(id);
        if (el) {
            el.innerHTML = (valid
                ? '<span class="material-symbols-outlined" style="font-size:1em;color:#2e7d32">check_circle</span> '
                : '<span class="material-symbols-outlined" style="font-size:1em;color:#c62828">cancel</span> ')
                + icons[id];
            el.className = 'req' + (valid ? ' valid' : '');
        }
    }
}
</script>

<footer class="main-footer">
    <div class="container">
        <p><span class="material-symbols-outlined">menu_book</span> Shaxsiy Kundalik &copy; <?= date('Y') ?> — Barcha huquqlar himoyalangan.</p>
    </div>
</footer>

</body>
</html>
