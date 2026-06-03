<!-- formulario_transporte.php -->
<form action="processa_transporte.php" method="POST" class="form-inline mt-3">
    <input type="hidden" name="setor_origem" value="<?php echo $setor_atual; ?>">

    <label for="setor_destino" class="mr-2">Enviar para:</label>
    <select name="setor_destino" class="form-control mr-2" required>
        <option value="">Selecione</option>
        <option value="Faturamento">Faturamento</option>
        <option value="SAME">SAME</option>
        <option value="Todas as Contas">Todas as Contas</option>
    </select>

    <label for="conta_id" class="mr-2">ID da Conta:</label>
    <input type="number" name="conta_id" class="form-control mr-2" required>

    <button type="submit" class="btn btn-primary">Transferir</button>
</form>
