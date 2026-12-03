
<?php
require_once root_path . "config/conectionDB.php";

$select_actions = "SELECT * FROM actions ORDER BY action_datetime DESC";
$result_actions = mysqli_query($conn, $select_actions);
?>

<div style="padding: 4px; background-color: white">
    <section class="section1" style="border-radius: 10px">
        <div class="s2-titulo">
            <h1>
                <span class="linha linha-esquerda"></span>
                <span class="texto-titulo">MOVIMENTAÇÕES</span>
                <span class="linha linha-direita"></span>
            </h1>
        </div>

        <div class="container-fluid" style="padding: 8px">
            <div class="d-flex flex-column quadros">

                <?php
                // Percorre todas as movimentações encontradas
                while ($action = mysqli_fetch_assoc($result_actions)) {

                    // Define o nome do tipo de movimentação
                    $action_type_name = ($action["action_type"] == "in") ? "Entrada" : "Saída";

                    // Define a cor do valor conforme o tipo de movimentação
                    $action_value_class = ($action["action_type"] == "in")
                        ? "text-success"
                        : "text-danger";

                    // Formata o valor monetário
                    $action_value_formatted = "R$ " . number_format(
                        $action["action_value"],
                        2,
                        ",",
                        "."
                    );

                    // Formata a data
                    $action_date = date(
                        'd/m/Y H:i',
                        strtotime($action["action_datetime"])
                    );

                    // Define o identificador do modal
                    $modal_id = "action" . $action["action_id"];
                ?>

                    <div class="row"
                        style="display: flex; align-items: stretch;"
                        data-bs-toggle="modal"
                        data-bs-target="#<?php echo $modal_id; ?>">

                        <span class="linha2"></span>

                        <div class="conteudo-acao">

                            <!-- Título da movimentação -->
                            <h1 style="font-size: 1.5rem; margin-bottom: 4px;">
                                <?php echo htmlspecialchars($action["action_title"]); ?>
                            </h1>

                            <!-- Descrição da movimentação -->
                            <?php if (!empty($action["action_description"])) { ?>
                                <p>
                                    <?php echo htmlspecialchars($action["action_description"]); ?>
                                </p>
                            <?php } ?>

                            <!-- Rodapé com o valor da movimentação -->
                            <div style="text-align: left; margin-top: 8px;">

                                <strong class="<?php echo $action_value_class; ?>"
                                    style="font-size: 0.95rem;">

                                    <?php echo $action_value_formatted; ?>

                                </strong>

                            </div>

                        </div>
                    </div>

                    <!-- Modal da edição -->
                    <?php require root_path . "pg_actions/actions_edit.php"?>

                <?php
                }
                ?>

            </div>
        </div>

        <div class="container-fluid fixed-bottom" style="padding-bottom: calc(10vh + 16px)">
            <div class="d-flex btn-registrar" style="">

                <button type="button" class="btn" data-bs-toggle="modal" data-bs-target="#actions_form"">
                    Registrar movimentação
                </button>

            </div>
        </div>

        <?php
            $form_mode = 'create';
            $form_action = [];
            $form_id = 'actions_form';
            include root_path . 'pg_actions/actions_form.php';
        ?>
    </section>
</div>
