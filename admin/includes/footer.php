        </div>
    </main>
</div>

<script>
// Alert auto dismiss
document.querySelectorAll('[data-dismiss]').forEach(el => {
    setTimeout(() => el.remove(), 5000);
});

// Confirm delete
function confirmDelete(form, name) {
    if (confirm('Yakin ingin menghapus "' + name + '"?')) {
        form.submit();
    }
}
</script>
</body>
</html>
