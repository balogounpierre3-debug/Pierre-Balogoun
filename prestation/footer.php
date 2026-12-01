<!-- ================= FOOTER ================= -->
    <footer class="foot">
      <span>© <?= date('Y') ?> Cérémonia</span>
      <span>Tous droits réservés</span>
    </footer>

  </main><!-- /main (ouvert dans header.php) -->
</div><!-- /app -->

<div class="overlay" id="overlay"></div>

<script>
/* Menu mobile — commun à toutes les pages */
(function () {
  var body = document.body;
  function toggleMenu(open) { body.classList.toggle('menu-open', open); }
  document.getElementById('burger').addEventListener('click', function () { toggleMenu(!body.classList.contains('menu-open')); });
  document.getElementById('overlay').addEventListener('click', function () { toggleMenu(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') toggleMenu(false); });
  window.addEventListener('resize', function () { if (window.innerWidth > 1024) toggleMenu(false); });
})();
</script>

<?php /* Scripts propres à une page : $page_script = code JS (sans balises <script>) */ ?>
<?php if (!empty($page_script)): ?>
<script><?= $page_script ?></script>
<?php endif; ?>

</body>
</html>