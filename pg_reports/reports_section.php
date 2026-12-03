
<?php
require_once root_path . 'config/conectionDB.php';

/*
|--------------------------------------------------------------------------
| FUNÇÕES AUXILIARES
|--------------------------------------------------------------------------
*/

function reports_empty_summary()
{
    return [
        'in' => 0.0,
        'out' => 0.0,
        'balance' => 0.0
    ];
}

function reports_add_value(&$summary, $action_type, $action_value)
{
    $value = (float) $action_value;

    if ($action_type === 'in') {
        $summary['in'] += $value;
        $summary['balance'] += $value;
    } else {
        $summary['out'] += $value;
        $summary['balance'] -= $value;
    }
}

function reports_money($value)
{
    return 'R$ ' . number_format((float) $value, 2, ',', '.');
}

function reports_valid_date($date)
{
    $date_object = DateTime::createFromFormat('Y-m-d', $date);

    return $date_object
        && $date_object->format('Y-m-d') === $date;
}

/*
|--------------------------------------------------------------------------
| RENDERIZAÇÃO DOS CARDS
|--------------------------------------------------------------------------
*/

function reports_render_metric($label, $summary)
{
?>
    <div class="report-metric">
        <div class="report-metric-main">
            <span>
                <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
            </span>

            <strong>
                <?php echo reports_money($summary['balance']); ?>
            </strong>
        </div>

        <div class="report-metric-details">
            <span>
                Entradas: <?php echo reports_money($summary['in']); ?>
            </span>

            <span>
                Saídas: <?php echo reports_money($summary['out']); ?>
            </span>
        </div>
    </div>
<?php
}

function reports_render_card($id, $title, $summary, $payments, $payment_methods)
{
    $collapse_id = 'payments_' . $id;
?>

    <div class="report-card">

        <h2 class="report-card-title">
            <?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>
        </h2>

        <!-- Saldo principal -->
        <div class="report-main-balance">

            <span class="report-balance-label">
                Saldo
            </span>

            <strong>
                <?php echo reports_money($summary['balance']); ?>
            </strong>

        </div>

        <!-- Entradas e saídas -->
        <div class="report-total-details">

            <div class="report-total-item">
                <span>Entradas</span>

                <strong class="text-success">
                    <?php echo reports_money($summary['in']); ?>
                </strong>
            </div>

            <div class="report-total-item">
                <span>Saídas</span>

                <strong class="text-danger">
                    <?php echo reports_money($summary['out']); ?>
                </strong>
            </div>

        </div>

        <hr>

        <!-- Botão para expandir os métodos de pagamento -->
        <button
            class="btn btn-outline-secondary btn-sm w-100 report-payment-button"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#<?php echo $collapse_id; ?>"
            aria-expanded="false"
            aria-controls="<?php echo $collapse_id; ?>">

            <span>Saldo por método de pagamento</span>
            <span class="report-arrow">▼</span>

        </button>

        <!-- Informações dos métodos de pagamento -->
        <div class="collapse" id="<?php echo $collapse_id; ?>">

            <div class="report-payment-content">

                <?php foreach ($payment_methods as $method => $label) { ?>

                    <div class="report-payment-item">

                        <strong>
                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                        </strong>

                        <div class="report-payment-balance">
                            Saldo:
                            <strong>
                                <?php echo reports_money($payments[$method]['balance']); ?>
                            </strong>
                        </div>

                        <div class="report-payment-details">

                            <span class="text-success">
                                Entradas:
                                <?php echo reports_money($payments[$method]['in']); ?>
                            </span>

                            <span class="text-danger">
                                Saídas:
                                <?php echo reports_money($payments[$method]['out']); ?>
                            </span>

                        </div>

                    </div>

                <?php } ?>

            </div>

        </div>

    </div>

<?php
}

/*
|--------------------------------------------------------------------------
| MÉTODOS DE PAGAMENTO
|--------------------------------------------------------------------------
*/

$payment_methods = [
    'dinheiro' => 'Dinheiro',
    'pix' => 'Pix',
    'cartao' => 'Cartão',
    'outra' => 'Outra'
];

/*
|--------------------------------------------------------------------------
| FILTROS DOS REPORT-CARDS
|--------------------------------------------------------------------------
*/

$available_cards = [
    'total',
    'services',
    'no_service'
];

// Identifica se o formulário de filtros já foi enviado.
$filters_submitted = isset($_GET['cards_filter']);

// Por padrão, todos os cards ficam visíveis.
if (!$filters_submitted) {

    $selected_cards = $available_cards;

} else {

    $selected_cards = $_GET['show_cards'] ?? [];

    if (!is_array($selected_cards)) {
        $selected_cards = [];
    }

    $selected_cards = array_values(
        array_intersect($selected_cards, $available_cards)
    );
}

$show_card = function ($card) use ($selected_cards) {
    return in_array($card, $selected_cards, true);
};

/*
|--------------------------------------------------------------------------
| FILTROS DE PERÍODO
|--------------------------------------------------------------------------
*/

$period = $_GET['period'] ?? 'all';

$available_periods = [
    'all',
    '1',
    '3',
    '7',
    '30',
    'custom'
];

if (!in_array($period, $available_periods, true)) {
    $period = 'all';
}

$date_start = $_GET['date_start'] ?? '';
$date_end = $_GET['date_end'] ?? '';

if (!is_string($date_start)) {
    $date_start = '';
}

if (!is_string($date_end)) {
    $date_end = '';
}

$filter_message = 'Exibindo todas as movimentações.';

/*
|--------------------------------------------------------------------------
| CONSULTA DAS MOVIMENTAÇÕES
|--------------------------------------------------------------------------
*/

$base_sql = "
    SELECT
        a.action_type,
        a.action_method,
        a.action_value,
        a.services_service_id
    FROM actions AS a
";

$where_sql = '';
$start_datetime = '';
$end_datetime = '';

if (in_array($period, ['1', '3', '7', '30'], true)) {

    $days = (int) $period;

    $initial_date = new DateTime('today');
    $initial_date->modify('-' . ($days - 1) . ' days');

    $start_datetime = $initial_date->format('Y-m-d 00:00:00');

    $where_sql = ' WHERE a.action_datetime >= ? ';

    $filter_message = 'Exibindo as movimentações dos últimos '
        . $days
        . ' dia(s).';

} elseif ($period === 'custom') {

    if (
        reports_valid_date($date_start)
        && reports_valid_date($date_end)
        && $date_start <= $date_end
    ) {

        $start_datetime = $date_start . ' 00:00:00';
        $end_datetime = $date_end . ' 23:59:59';

        $where_sql = ' WHERE a.action_datetime BETWEEN ? AND ? ';

        $filter_message = 'Período: '
            . date('d/m/Y', strtotime($date_start))
            . ' até '
            . date('d/m/Y', strtotime($date_end))
            . '.';

    } else {

        $filter_message = 'Selecione um período personalizado válido.';

    }
}

/*
|--------------------------------------------------------------------------
| EXECUÇÃO DA CONSULTA
|--------------------------------------------------------------------------
*/

$sql = $base_sql . $where_sql
    . ' ORDER BY a.action_datetime DESC';

if ($where_sql !== '') {

    $statement = mysqli_prepare($conn, $sql);

    if ($statement) {

        if ($period === 'custom') {

            mysqli_stmt_bind_param(
                $statement,
                'ss',
                $start_datetime,
                $end_datetime
            );

        } else {

            mysqli_stmt_bind_param(
                $statement,
                's',
                $start_datetime
            );

        }

        mysqli_stmt_execute($statement);

        $result_actions = mysqli_stmt_get_result($statement);

    } else {

        $result_actions = false;

    }

} else {

    $result_actions = mysqli_query($conn, $sql);

}

/*
|--------------------------------------------------------------------------
| ESTRUTURAS DOS RELATÓRIOS
|--------------------------------------------------------------------------
*/

// Saldo geral.
$all_total = reports_empty_summary();
$all_payments = [];

// Saldo das movimentações com serviço.
$services_total = reports_empty_summary();
$services_payments = [];

// Saldo das movimentações sem serviço.
$no_service_total = reports_empty_summary();
$no_service_payments = [];

// Inicializa os métodos de pagamento.
foreach ($payment_methods as $method => $label) {

    $all_payments[$method] = reports_empty_summary();

    $services_payments[$method] = reports_empty_summary();

    $no_service_payments[$method] = reports_empty_summary();

}

/*
|--------------------------------------------------------------------------
| PROCESSAMENTO DAS MOVIMENTAÇÕES
|--------------------------------------------------------------------------
*/

if ($result_actions) {

    while ($action = mysqli_fetch_assoc($result_actions)) {

        $action_type = $action['action_type'];
        $action_value = $action['action_value'];
        $action_method = $action['action_method'];
        $service_id = $action['services_service_id'];

        /*
        |--------------------------------------------------------------------------
        | TODAS AS MOVIMENTAÇÕES
        |--------------------------------------------------------------------------
        */

        reports_add_value(
            $all_total,
            $action_type,
            $action_value
        );

        if (isset($all_payments[$action_method])) {

            reports_add_value(
                $all_payments[$action_method],
                $action_type,
                $action_value
            );

        }

        /*
        |--------------------------------------------------------------------------
        | MOVIMENTAÇÕES COM SERVIÇO
        |--------------------------------------------------------------------------
        */

        if ($service_id !== null) {

            reports_add_value(
                $services_total,
                $action_type,
                $action_value
            );

            if (isset($services_payments[$action_method])) {

                reports_add_value(
                    $services_payments[$action_method],
                    $action_type,
                    $action_value
                );

            }

        /*
        |--------------------------------------------------------------------------
        | MOVIMENTAÇÕES SEM SERVIÇO
        |--------------------------------------------------------------------------
        */

        } else {

            reports_add_value(
                $no_service_total,
                $action_type,
                $action_value
            );

            if (isset($no_service_payments[$action_method])) {

                reports_add_value(
                    $no_service_payments[$action_method],
                    $action_type,
                    $action_value
                );

            }

        }

    }

}

?>

<style>

/*
|--------------------------------------------------------------------------
| ESTRUTURA GERAL
|--------------------------------------------------------------------------
*/

.reports-row {
    background: transparent !important;
    padding: 0 !important;
    margin: 0 0 16px 0 !important;
}

.report-card {
    height: 100%;
    background-color: white;
    border: 1px solid #ddd;
    border-radius: 10px;
    padding: 18px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
}

/*
|--------------------------------------------------------------------------
| TÍTULO DO CARD
|--------------------------------------------------------------------------
*/

.report-card-title {
    color: #a90000;
    font-size: 20px;
    font-weight: bold;
    margin: 0 0 18px 0;
    text-align: center;
}

/*
|--------------------------------------------------------------------------
| SALDO PRINCIPAL
|--------------------------------------------------------------------------
*/

.report-main-balance {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    padding: 12px 0;
}

.report-balance-label {
    color: #666;
    font-size: 15px;
}

.report-main-balance strong {
    color: #111;
    font-size: 28px;
    font-weight: bold;
}

/*
|--------------------------------------------------------------------------
| ENTRADAS E SAÍDAS
|--------------------------------------------------------------------------
*/

.report-total-details {
    display: flex;
    justify-content: space-around;
    gap: 10px;
    margin-top: 12px;
}

.report-total-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    font-size: 14px;
}

.report-total-item strong {
    font-size: 15px;
}

/*
|--------------------------------------------------------------------------
| BOTÃO DE MÉTODOS DE PAGAMENTO
|--------------------------------------------------------------------------
*/

.report-payment-button {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 12px;
    font-size: 14px;
    font-weight: 500;
}

.report-arrow {
    transition: transform 0.2s ease;
}

.report-payment-button[aria-expanded="true"] .report-arrow {
    transform: rotate(180deg);
}

/*
|--------------------------------------------------------------------------
| CONTEÚDO EXPANDIDO
|--------------------------------------------------------------------------
*/

.report-payment-content {
    padding-top: 10px;
}

.report-payment-item {
    padding: 12px 4px;
    border-bottom: 1px solid #e5e5e5;
}

.report-payment-item:last-child {
    border-bottom: none;
}

.report-payment-item > strong {
    display: block;
    font-size: 15px;
    margin-bottom: 6px;
}

.report-payment-balance {
    display: flex;
    justify-content: space-between;
    font-size: 14px;
    margin-bottom: 5px;
}

.report-payment-details {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    font-size: 12px;
    flex-wrap: wrap;
}

/*
|--------------------------------------------------------------------------
| BOTÃO DE FILTRAGEM
|--------------------------------------------------------------------------
*/

.report-filter-button {
    padding: 12px 22px;
    border-radius: 8px;
    font-weight: bold;
}

/*
|--------------------------------------------------------------------------
| FILTROS
|--------------------------------------------------------------------------
*/

.filter-section-title {
    font-size: 16px;
    font-weight: bold;
    margin-bottom: 12px;
}

.report-filter-card {
    padding: 10px 0;
}

.report-filter-card .form-check {
    margin-bottom: 12px;
}

.custom-date-fields {
    display: none;
}

.custom-date-fields.active {
    display: block;
}

/*
|--------------------------------------------------------------------------
| RESPONSIVIDADE
|--------------------------------------------------------------------------
*/

@media (max-width: 576px) {

    .report-card {
        padding: 15px;
    }

    .report-card-title {
        font-size: 18px;
    }

    .report-main-balance strong {
        font-size: 25px;
    }

    .report-total-details {
        gap: 5px;
    }

    .report-total-item {
        font-size: 13px;
    }

    .report-total-item strong {
        font-size: 13px;
    }

}

</style>

<div style="padding: 4px; background-color: white">

    <section class="section1">

        <!-- TÍTULO -->
        <div class="s2-titulo">

            <h1>
                <span class="linha linha-esquerda"></span>

                <span class="texto-titulo">
                    RELATÓRIOS
                </span>

                <span class="linha linha-direita"></span>
            </h1>

        </div>

        <div class="container-fluid" style="margin-top: 8px">

            <!-- MENSAGEM DO FILTRO -->
            <p class="text-white text-center">
                <?php
                echo htmlspecialchars(
                    $filter_message,
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

            <div class="d-flex flex-column quadros">

                <!-- CARD 1: SALDO TOTAL -->
                <?php if ($show_card('total')) { ?>

                    <div class="row reports-row">

                        <div class="col-12">

                            <?php
                            reports_render_card(
                                'total',
                                'Saldo total',
                                $all_total,
                                $all_payments,
                                $payment_methods
                            );
                            ?>

                        </div>

                    </div>

                <?php } ?>

                <!-- CARD 2: MOVIMENTAÇÕES COM SERVIÇO -->
                <?php if ($show_card('services')) { ?>

                    <div class="row reports-row">

                        <div class="col-12">

                            <?php
                            reports_render_card(
                                'services',
                                'Movimentações com serviço',
                                $services_total,
                                $services_payments,
                                $payment_methods
                            );
                            ?>

                        </div>

                    </div>

                <?php } ?>

                <!-- CARD 3: MOVIMENTAÇÕES SEM SERVIÇO -->
                <?php if ($show_card('no_service')) { ?>

                    <div class="row reports-row">

                        <div class="col-12">

                            <?php
                            reports_render_card(
                                'no_service',
                                'Movimentações sem serviço',
                                $no_service_total,
                                $no_service_payments,
                                $payment_methods
                            );
                            ?>

                        </div>

                    </div>

                <?php } ?>

                <!-- NENHUM CARD SELECIONADO -->
                <?php if (empty($selected_cards)) { ?>

                    <div class="text-center py-4">

                        <p class="text-muted">
                            Nenhum relatório selecionado.
                            Utilize o botão Filtrar para escolher
                            quais informações deseja visualizar.
                        </p>

                    </div>

                <?php } ?>

            </div>

        </div>

        <!-- BOTÃO FIXO DE FILTRAGEM -->
        <div
            class="container-fluid fixed-bottom"
            style="padding-bottom: calc(10vh + 16px)">

            <div class="d-flex justify-content-end">

                <button
                    type="button"
                    class="btn btn-secondary report-filter-button"
                    data-bs-toggle="modal"
                    data-bs-target="#modalFiltro">

                    Filtrar

                </button>

            </div>

        </div>

    </section>

</div>

<!--
|--------------------------------------------------------------------------
| MODAL DE FILTRAGEM
|--------------------------------------------------------------------------
-->

<div class="modal fade" id="modalFiltro" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <form
                method="GET"
                action="<?php echo root_url; ?>reports.php">

                <div class="modal-header">

                    <h5 class="modal-title">
                        Filtrar relatórios
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <!--
                    |--------------------------------------------------------------------------
                    | FILTRO DE PERÍODO
                    |--------------------------------------------------------------------------
                    -->

                    <h6 class="filter-section-title">
                        Período
                    </h6>

                    <div class="mb-3">

                        <label
                            class="form-label"
                            for="period">

                            Selecionar período

                        </label>

                        <select
                            class="form-select"
                            name="period"
                            id="period">

                            <option
                                value="all"
                                <?php echo $period === 'all' ? 'selected' : ''; ?>>

                                Todo o período

                            </option>

                            <option
                                value="1"
                                <?php echo $period === '1' ? 'selected' : ''; ?>>

                                Último dia

                            </option>

                            <option
                                value="3"
                                <?php echo $period === '3' ? 'selected' : ''; ?>>

                                Últimos 3 dias

                            </option>

                            <option
                                value="7"
                                <?php echo $period === '7' ? 'selected' : ''; ?>>

                                Últimos 7 dias

                            </option>

                            <option
                                value="30"
                                <?php echo $period === '30' ? 'selected' : ''; ?>>

                                Últimos 30 dias

                            </option>

                            <option
                                value="custom"
                                <?php echo $period === 'custom' ? 'selected' : ''; ?>>

                                Personalizado

                            </option>

                        </select>

                    </div>

                    <!-- DATAS PERSONALIZADAS -->
                    <div
                        id="customDateFields"
                        class="custom-date-fields">

                        <div class="mb-3">

                            <label
                                class="form-label"
                                for="date_start">

                                Data inicial

                            </label>

                            <input
                                class="form-control"
                                type="date"
                                name="date_start"
                                id="date_start"
                                value="<?php echo htmlspecialchars($date_start, ENT_QUOTES, 'UTF-8'); ?>">

                        </div>

                        <div class="mb-3">

                            <label
                                class="form-label"
                                for="date_end">

                                Data final

                            </label>

                            <input
                                class="form-control"
                                type="date"
                                name="date_end"
                                id="date_end"
                                value="<?php echo htmlspecialchars($date_end, ENT_QUOTES, 'UTF-8'); ?>">

                        </div>

                    </div>

                    <hr>

                    <!--
                    |--------------------------------------------------------------------------
                    | FILTRO DOS REPORT-CARDS
                    |--------------------------------------------------------------------------
                    -->

                    <h6 class="filter-section-title">
                        Informações exibidas
                    </h6>

                    <p class="text-muted small">
                        Selecione quais relatórios deseja visualizar.
                    </p>

                    <!-- Identifica que os filtros foram enviados -->
                    <input
                        type="hidden"
                        name="cards_filter"
                        value="1">

                    <!-- CARD 1 -->
                    <div class="report-filter-card">

                        <div class="form-check">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="show_cards[]"
                                value="total"
                                id="filter_total"
                                <?php echo $show_card('total') ? 'checked' : ''; ?>>

                            <label
                                class="form-check-label"
                                for="filter_total">

                                Saldo total

                            </label>

                        </div>

                    </div>

                    <!-- CARD 2 -->
                    <div class="report-filter-card">

                        <div class="form-check">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="show_cards[]"
                                value="services"
                                id="filter_services"
                                <?php echo $show_card('services') ? 'checked' : ''; ?>>

                            <label
                                class="form-check-label"
                                for="filter_services">

                                Movimentações com serviço

                            </label>

                        </div>

                    </div>

                    <!-- CARD 3 -->
                    <div class="report-filter-card">

                        <div class="form-check">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="show_cards[]"
                                value="no_service"
                                id="filter_no_service"
                                <?php echo $show_card('no_service') ? 'checked' : ''; ?>>

                            <label
                                class="form-check-label"
                                for="filter_no_service">

                                Movimentações sem serviço

                            </label>

                        </div>

                    </div>

                </div>

                <!-- BOTÕES -->
                <div class="modal-footer">

                    <a
                        href="<?php echo root_url; ?>reports.php"
                        class="btn btn-secondary">

                        Limpar filtros

                    </a>

                    <button
                        type="submit"
                        class="btn btn-primary">

                        Aplicar filtros

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<!--
|--------------------------------------------------------------------------
| JAVASCRIPT DOS FILTROS
|--------------------------------------------------------------------------
-->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const periodSelect = document.getElementById('period');

    const customDateFields = document.getElementById('customDateFields');

    const dateStart = document.getElementById('date_start');

    const dateEnd = document.getElementById('date_end');

    /*
    |--------------------------------------------------------------------------
    | EXIBIÇÃO DAS DATAS PERSONALIZADAS
    |--------------------------------------------------------------------------
    */

    function toggleCustomDates() {

        if (periodSelect.value === 'custom') {

            customDateFields.classList.add('active');

            dateStart.required = true;
            dateEnd.required = true;

        } else {

            customDateFields.classList.remove('active');

            dateStart.required = false;
            dateEnd.required = false;

        }

    }

    periodSelect.addEventListener('change', toggleCustomDates);

    // Executa também quando a página é carregada.
    toggleCustomDates();

    /*
    |--------------------------------------------------------------------------
    | VALIDAÇÃO DO PERÍODO PERSONALIZADO
    |--------------------------------------------------------------------------
    */

    const filterForm = document.querySelector('#modalFiltro form');

    filterForm.addEventListener('submit', function (event) {

        if (periodSelect.value === 'custom') {

            if (!dateStart.value || !dateEnd.value) {

                event.preventDefault();

                alert('Informe a data inicial e a data final.');

                return;

            }

            if (dateStart.value > dateEnd.value) {

                event.preventDefault();

                alert('A data inicial não pode ser posterior à data final.');

                return;

            }

        }

    });

});

</script>
