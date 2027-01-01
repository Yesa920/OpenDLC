<?php
// Se incluye desde cliente.php: muestra "Vincular con Google" o "Google vinculado"
$idGoogle = (int)($_SESSION['id_cliente'] ?? 0);
$clientId = getenv('GOOGLE_CLIENT_ID');
if ($idGoogle > 0 && $clientId):
    $cg = mysqli_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASS'), getenv('DB_NAME'));
    $st = $cg->prepare("SELECT google_id, contrasegna FROM cliente WHERE id_cliente = ?");
    $st->bind_param('i', $idGoogle);
    $st->execute();
    $cuenta = $st->get_result()->fetch_assoc();
    $cg->close();
    $_SESSION['csrf_vincular'] ??= bin2hex(random_bytes(32));
    $aviso = $_SESSION['msg_google'] ?? '';
    unset($_SESSION['msg_google']);
?>
<style>
  .google-menu { padding: 10px 15px; border-top: 1px solid #eee; border-bottom: 1px solid #eee; }
  .google-menu form { margin: 0; font-size: 13px; color: #166534; }
  .google-menu .aviso { margin: 0 0 8px; font-size: 12px; line-height: 1.4; color: #1e293b; overflow-wrap: anywhere; }
  .google-menu #boton-google { display: flex; justify-content: center; }
  .google-menu .desvincular { display: block; margin: 6px 0 0; padding: 0; width: auto; background: none; border: 0;
                              box-shadow: none; color: #b91c1c; font-size: 12px; text-decoration: underline; cursor: pointer; }
</style>
<div class="google-menu">
  <?php if ($aviso): ?><p class="aviso"><?= htmlspecialchars($aviso) ?></p>
    <!-- abre el menu para que se vea el aviso -->
    <script>document.querySelector(".perfil").classList.add("active");</script>
  <?php endif; ?>

  <form id="form-google" method="post" action="UID/iniciar_sesion/vincular_google.php">
    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf_vincular'] ?>">
    <input type="hidden" name="credential" id="credential-google">
    <?php if (!empty($cuenta['google_id'])): ?>
      ✓ Cuenta de Google vinculada
      <?php if ($cuenta['contrasegna'] !== ''): ?>
        <button type="submit" class="desvincular" name="desvincular" value="1">Desvincular</button>
      <?php endif; ?>
    <?php endif; ?>
  </form>

  <?php if ($cuenta && empty($cuenta['google_id'])): ?>
    <div id="boton-google"></div>
    <script>
      function iniciarGoogle() {
        google.accounts.id.initialize({
          client_id: <?= json_encode($clientId) ?>,
          callback: function (r) {
            document.getElementById('credential-google').value = r.credential;
            document.getElementById('form-google').submit();
          }
        });
        google.accounts.id.renderButton(document.getElementById('boton-google'), { text: 'continue_with', size: 'medium', width: 180 });
      }
    </script>
    <script src="https://accounts.google.com/gsi/client" async onload="iniciarGoogle()"></script>
  <?php endif; ?>
</div>
<?php endif; ?>
