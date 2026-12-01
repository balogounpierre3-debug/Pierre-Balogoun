    <!-- ================= FOOTER ================= -->
    <footer class="foot">
      <span>© <?= date('Y') ?> Cérémonia — Administration</span>
      <span>Espace réservé aux administrateurs</span>
    </footer>

  </main><!-- /main (ouvert dans header.php) -->
</div><!-- /app -->

<div class="overlay" id="overlay"></div>
<div class="toast" id="toast" role="status"></div>

<script>
/* Menu mobile + notifications — communs à toutes les pages admin */
(function () {
  var body = document.body;
  function toggleMenu(open) { body.classList.toggle('menu-open', open); }
  document.getElementById('burger').addEventListener('click', function () { toggleMenu(!body.classList.contains('menu-open')); });
  document.getElementById('overlay').addEventListener('click', function () { toggleMenu(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') toggleMenu(false); });
  window.addEventListener('resize', function () { if (window.innerWidth > 1024) toggleMenu(false); });

  /* window.toast('message') utilisable dans toutes les pages */
  window.toast = function (msg) {
    var t = document.getElementById('toast'); t.textContent = msg; t.classList.add('show');
    clearTimeout(window.toast._t); window.toast._t = setTimeout(function () { t.classList.remove('show'); }, 2200);
  };
})();
</script>

<?php /* Scripts propres à une page : $page_script = code JS (sans balises <script>) */ ?>
<?php if (!empty($page_script)): ?>
<script><?= $page_script ?></script>
<?php endif; ?>

</body>
</html>