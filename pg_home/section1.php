
<?php
require_once root_path . "config/conectionDB.php";

// Busca somente os serviços pendentes.
$select_services = "SELECT * FROM services
                    WHERE service_status = 'Pendente'
                    ORDER BY service_date DESC";

$result_services = mysqli_query($conn, $select_services);
?>

<div style="padding-left: 4px; padding-right: 4px; background-color: white">

    <section class="section1">

        <!-- TÍTULO DA SEÇÃO -->
        <div class="s2-titulo">

            <h1>
                <span class="linha linha-esquerda"></span>
                <span class="texto-titulo">INFORMAÇÕES</span>
                <span class="linha linha-direita"></span>
            </h1>

        </div>

        <div class="container-fluid" style="margin-top: 8px">

            <div class="d-flex flex-column quadros">

                <?php if ($result_services && mysqli_num_rows($result_services) > 0) { ?>

                    <?php while ($service = mysqli_fetch_assoc($result_services)) {

                        $service_id = (int) $service['service_id'];

                        $service_date = date(
                            'd/m/Y',
                            strtotime($service['service_date'])
                        );

                        $service_status = $service['service_status'] ?? 'Pendente';

                        $status_class = 'bg-warning text-dark';

                        $modal_id = 'home_service_' . $service_id;

                        /*
                        |--------------------------------------------------------------------------
                        | BUSCA AS MOVIMENTAÇÕES VINCULADAS AO SERVIÇO
                        |--------------------------------------------------------------------------
                        */

                        $select_actions = "SELECT
                                                action_title,
                                                action_type,
                                                action_value
                                            FROM actions
                                            WHERE services_service_id = $service_id
                                            ORDER BY action_datetime DESC";

                        $result_actions = mysqli_query($conn, $select_actions);
                    ?>

                        <!--
                        |--------------------------------------------------------------------------
                        | ROW DO SERVIÇO
                        |--------------------------------------------------------------------------
                        -->

                        <div class="row"
                            style="display: flex; align-items: center; justify-content: flex-start; gap: 10px;"
                            data-bs-toggle="modal"
                            data-bs-target="#<?php echo $modal_id; ?>">

                            <!-- TÍTULO -->
                            <h1 style="margin: 0; flex: 1; text-align: left;">

                                <?php
                                echo htmlspecialchars(
                                    $service['service_title'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>

                            </h1>

                            <!-- STATUS ALINHADO À ESQUERDA DO ROW -->
                            <span class="badge <?php echo $status_class; ?>"
                                style="flex-shrink: 0;">

                                <?php
                                echo htmlspecialchars(
                                    $service_status,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>

                            </span>

                        </div>

                        <!--
                        |--------------------------------------------------------------------------
                        | MODAL DO SERVIÇO
                        |--------------------------------------------------------------------------
                        -->

                        <div class="modal fade"
                            id="<?php echo $modal_id; ?>"
                            tabindex="-1">

                            <div class="modal-dialog modal-dialog-centered">

                                <div class="modal-content">

                                    <!-- CABEÇALHO -->
                                    <div class="modal-header">

                                        <h5 class="modal-title">

                                            <?php
                                            echo htmlspecialchars(
                                                $service['service_title'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );
                                            ?>

                                        </h5>

                                        <button type="button"
                                            class="btn-close"
                                            data-bs-dismiss="modal">
                                        </button>

                                    </div>

                                    <!-- CONTEÚDO -->
                                    <div class="modal-body">

                                        <!-- DESCRIÇÃO -->
                                        <p>

                                            <strong>Descrição:</strong>

                                            <?php
                                            echo htmlspecialchars(
                                                $service['service_description'] ?? '',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );
                                            ?>

                                        </p>

                                        <!-- DATA -->
                                        <p>

                                            <strong>Data:</strong>

                                            <?php echo $service_date; ?>

                                        </p>

                                        <!-- STATUS -->
                                        <p>

                                            <strong>Status:</strong>

                                            <span class="badge <?php echo $status_class; ?>">

                                                <?php
                                                echo htmlspecialchars(
                                                    $service_status,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                );
                                                ?>

                                            </span>

                                        </p>

                                        <!--
                                        |--------------------------------------------------------------------------
                                        | LISTA DE MOVIMENTAÇÕES
                                        |--------------------------------------------------------------------------
                                        -->

                                        <hr>

                                        <h6 style="font-weight: bold; margin-bottom: 16px;">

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
                                                <div style="padding: 10px 4px; border-bottom: 1px solid #e5e5e5;">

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

                                            <p class="text-muted text-center">

                                                Nenhuma movimentação vinculada a este serviço.

                                            </p>

                                        <?php } ?>

                                    </div>

                                </div>

                            </div>

                        </div>

                    <?php } ?>

                <?php } else { ?>

                    <!-- NENHUM SERVIÇO PENDENTE -->
                    <div class="alert alert-info">

                        Nenhum serviço pendente.

                    </div>

                <?php } ?>

            </div>

        </div>

    </section>

</div>
