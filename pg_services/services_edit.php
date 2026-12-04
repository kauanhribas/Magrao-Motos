
<?php
// Identifica o serviço atual.
$service_id = (int) $service['service_id'];

// Busca todas as movimentações vinculadas ao serviço.
$select_actions = mysqli_prepare(
    $conn,
    "SELECT
        action_title,
        action_type,
        action_value
     FROM actions
     WHERE services_service_id = ?
     ORDER BY action_datetime DESC"
);

$result_actions = false;

if ($select_actions) {

    mysqli_stmt_bind_param(
        $select_actions,
        'i',
        $service_id
    );

    mysqli_stmt_execute($select_actions);

    $result_actions = mysqli_stmt_get_result($select_actions);
}
?>

<div class="modal fade" id="<?php echo $modal_id; ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">
                    <?php echo htmlspecialchars($service["service_title"], ENT_QUOTES, 'UTF-8'); ?>
                </h5>

                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <!-- INFORMAÇÕES DO SERVIÇO -->
                <div style="margin: 8px; margin-bottom: 24px">

                    <p>
                        <strong>Descrição:</strong>
                        <?php echo htmlspecialchars($service["service_description"] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    </p>

                    <p>
                        <strong>Data:</strong>
                        <?php echo $service_date; ?>
                    </p>

                    <?php
                        $service_status = $service['service_status'] ?? 'Pendente';

                        $status_class = $service_status === 'Encerrado'
                            ? 'bg-success'
                            : 'bg-warning text-dark';
                    ?>

                    <p>
                        <strong>Status:</strong>

                        <span class="badge <?php echo $status_class; ?>">
                            <?php echo htmlspecialchars($service_status, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </p>

                </div>

                <!--
                |--------------------------------------------------------------------------
                | MOVIMENTAÇÕES VINCULADAS AO SERVIÇO
                |--------------------------------------------------------------------------
                -->

                <hr>

                <h6 style="font-weight: bold; margin: 8px 8px 16px;">
                    Movimentações do serviço
                </h6>

                <?php if ($result_actions && mysqli_num_rows($result_actions) > 0) { ?>

                    <?php while ($action = mysqli_fetch_assoc($result_actions)) {

                        // Define a cor conforme o tipo da movimentação.
                        $action_value_class = $action['action_type'] === 'in'
                            ? 'text-success'
                            : 'text-danger';

                        // Formata o valor monetário.
                        $action_value_formatted = 'R$ ' . number_format(
                            (float) $action['action_value'],
                            2,
                            ',',
                            '.'
                        );

                    ?>

                        <!-- MOVIMENTAÇÃO -->
                        <div style="padding: 10px 8px; border-bottom: 1px solid #e5e5e5;">

                            <!-- PRIMEIRA LINHA: TÍTULO -->
                            <div style="text-align: left; margin-bottom: 5px;">

                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $action['action_title'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                    ?>
                                </strong>

                            </div>

                            <!-- SEGUNDA LINHA: VALOR -->
                            <div style="text-align: left;">

                                <strong class="<?php echo $action_value_class; ?>">
                                    <?php echo $action_value_formatted; ?>
                                </strong>

                            </div>

                        </div>

                    <?php } ?>

                <?php } else { ?>

                    <p class="text-muted text-center" style="margin: 16px 8px;">

                        Nenhuma movimentação vinculada a este serviço.

                    </p>

                <?php } ?>

                <!--
                |--------------------------------------------------------------------------
                | BOTÕES DE EDIÇÃO E EXCLUSÃO
                |--------------------------------------------------------------------------
                -->

                <div style="display: flex; justify-content: center; margin: 16px 8px;">

                    <button class="btn btn-success"
                        style="margin-right: 12px"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#edit_service_<?php echo $service_id; ?>"
                        aria-expanded="false"
                        aria-controls="edit_service_<?php echo $service_id; ?>">

                        Editar

                    </button>

                    <form action="<?php echo root_url; ?>pg_services/services_action.php"
                        method="POST"
                        onsubmit="return confirm('Deseja realmente excluir este serviço?');">

                        <input type="hidden" name="service_mode" value="delete">

                        <input type="hidden" name="service_id"
                            value="<?php echo $service_id; ?>">

                        <button class="btn btn-danger" type="submit">
                            Excluir
                        </button>

                    </form>

                </div>

                <!--
                |--------------------------------------------------------------------------
                | FORMULÁRIO DE EDIÇÃO
                |--------------------------------------------------------------------------
                -->

                <div class="collapse mt-3"
                    id="edit_service_<?php echo $service_id; ?>">

                    <hr style="margin-top: 24px; margin-bottom: 24px">

                    <div style="margin: 8px; display: flex; justify-content: center">
                        <h3>EDITAR SERVIÇO</h3>
                    </div>

                    <?php
                        $form_mode = 'update';
                        $form_service = $service;
                        $form_id = 'edit_service_' . $service_id;

                        include root_path . 'pg_services/services_form.php';
                    ?>

                </div>

            </div>
        </div>
    </div>
</div>
