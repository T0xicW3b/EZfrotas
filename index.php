<?php
include 'conexao.php';

$statusPermitidos = ['DISPONIVEL', 'EM USO', 'MANUTENCAO'];
$tiposPermitidos = ['carro', 'moto', 'caminhao'];
$mensagem = '';
$tipoMensagem = '';
$abrirFormulario = false;
$formulario = [
    'id' => '',
    'tipo' => 'carro',
    'placa' => '',
    'marca' => '',
    'modelo' => '',
    'ano' => '',
    'km' => '0',
    'status' => 'DISPONIVEL',
    'portas' => '4',
    'combustivel' => 'flex',
    'cilindradas' => '',
    'eixo' => '',
    'cargas_kg' => '',
];
$veiculos = [];
$falhaConsulta = false;
$escape = static fn ($valor): string => htmlspecialchars(
    (string) $valor,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

if (($_GET['salvo'] ?? '') === '1') {
    $mensagem = 'Veículo adicionado à frota.';
    $tipoMensagem = 'sucesso';
} elseif (($_GET['atualizado'] ?? '') === '1') {
    $mensagem = 'Veículo atualizado com sucesso.';
    $tipoMensagem = 'sucesso';
} elseif (($_GET['excluido'] ?? '') === '1') {
    $mensagem = 'Veículo excluído.';
    $tipoMensagem = 'sucesso';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($formulario as $campo => $valor) {
        if (isset($_POST[$campo]) && is_string($_POST[$campo])) {
            $formulario[$campo] = trim($_POST[$campo]);
        }
    }

    if (($_POST['acao'] ?? '') === 'excluir') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            $mensagem = 'Não foi possível identificar o veículo.';
            $tipoMensagem = 'erro';
        } else {
            try {
                $conexao->begin_transaction();

                foreach (['carro', 'moto', 'caminhao'] as $tabela) {
                    $stmt = $conexao->prepare("DELETE FROM {$tabela} WHERE frota_id = ?");
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                }

                $stmt = $conexao->prepare('DELETE FROM frota WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $removido = $stmt->affected_rows > 0;
                $stmt->close();
                $conexao->commit();

                if (!$removido) {
                    $mensagem = 'Este veículo não foi encontrado.';
                    $tipoMensagem = 'erro';
                } else {
                    header('Location: index.php?excluido=1');
                    exit;
                }
            } catch (mysqli_sql_exception $erro) {
                $conexao->rollback();
                error_log('EZfrota: falha ao excluir veículo: ' . $erro->getMessage());
                $mensagem = 'Não foi possível excluir. Tente novamente.';
                $tipoMensagem = 'erro';
            }
        }
    } elseif (($_POST['acao'] ?? '') !== 'salvar') {
        $mensagem = 'Não foi possível processar o cadastro.';
        $tipoMensagem = 'erro';
    } else {
        $tipo = $formulario['tipo'];
        $placa = strtoupper((string) preg_replace('/[^A-Z0-9]/', '', $formulario['placa']));
        $marca = $formulario['marca'];
        $modelo = $formulario['modelo'];
        $ano = filter_var($formulario['ano'], FILTER_VALIDATE_INT);
        $km = filter_var($formulario['km'], FILTER_VALIDATE_INT);
        $status = $formulario['status'];
        $portas = filter_var($formulario['portas'], FILTER_VALIDATE_INT);
        $combustivel = $formulario['combustivel'];
        $cilindradas = filter_var($formulario['cilindradas'], FILTER_VALIDATE_INT);
        $eixo = filter_var($formulario['eixo'], FILTER_VALIDATE_INT);
        $cargasKg = filter_var($formulario['cargas_kg'], FILTER_VALIDATE_FLOAT);
        $id = $formulario['id'] === '' ? null : filter_var($formulario['id'], FILTER_VALIDATE_INT);
        $dadosInvalidos = false;

        if ($id === false || $id !== null && $id < 1) {
            $dadosInvalidos = true;
        }
        if (!in_array($tipo, $tiposPermitidos, true)) {
            $dadosInvalidos = true;
        }
        if (!preg_match('/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/', $placa)) {
            $dadosInvalidos = true;
        }
        if ($marca === '' || mb_strlen($marca) > 40 || $modelo === '' || mb_strlen($modelo) > 50) {
            $dadosInvalidos = true;
        }
        if ($ano === false || $ano < 1900 || $ano > (int) date('Y') + 1) {
            $dadosInvalidos = true;
        }
        if ($km === false || $km < 0) {
            $dadosInvalidos = true;
        }
        if (!in_array($status, $statusPermitidos, true)) {
            $dadosInvalidos = true;
        }
        if ($tipo === 'carro' && (
            $portas === false || $portas < 2 || $portas > 5
            || !in_array($combustivel, ['gasolina', 'etanol', 'flex', 'diesel', 'eletrico', 'hibrido'], true)
        )) {
            $dadosInvalidos = true;
        }
        if ($tipo === 'moto' && ($cilindradas === false || $cilindradas < 1)) {
            $dadosInvalidos = true;
        }
        if ($tipo === 'caminhao' && (
            $eixo === false || $eixo < 1 || $cargasKg === false || $cargasKg <= 0
        )) {
            $dadosInvalidos = true;
        }

        if ($dadosInvalidos) {
            $mensagem = 'Verifique os dados informados e tente novamente.';
            $tipoMensagem = 'erro';
            $abrirFormulario = true;
        } else {
            try {
                $conexao->begin_transaction();

                if ($id === null) {
                    $resultadoId = $conexao->query('SELECT COALESCE(MAX(id), 0) + 1 AS proximo_id FROM frota');
                    $veiculoId = (int) $resultadoId->fetch_assoc()['proximo_id'];
                    $resultadoId->free();

                    $stmt = $conexao->prepare(
                        'INSERT INTO frota (id, placa, marca, modelo, ano, km, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->bind_param('isssiis', $veiculoId, $placa, $marca, $modelo, $ano, $km, $status);
                } else {
                    $veiculoId = $id;
                    $stmt = $conexao->prepare(
                        'UPDATE frota SET placa = ?, marca = ?, modelo = ?, ano = ?, km = ?, status = ? WHERE id = ?'
                    );
                    $stmt->bind_param('sssiisi', $placa, $marca, $modelo, $ano, $km, $status, $veiculoId);
                }
                $stmt->execute();
                $stmt->close();

                if ($id !== null) {
                    $stmt = $conexao->prepare('DELETE FROM carro WHERE frota_id = ?');
                    $stmt->bind_param('i', $veiculoId);
                    $stmt->execute();
                    $stmt->close();

                    $stmt = $conexao->prepare('DELETE FROM moto WHERE frota_id = ?');
                    $stmt->bind_param('i', $veiculoId);
                    $stmt->execute();
                    $stmt->close();

                    $stmt = $conexao->prepare('DELETE FROM caminhao WHERE frota_id = ?');
                    $stmt->bind_param('i', $veiculoId);
                    $stmt->execute();
                    $stmt->close();
                }

                if ($tipo === 'carro') {
                    $stmt = $conexao->prepare('INSERT INTO carro (frota_id, portas, combustivel) VALUES (?, ?, ?)');
                    $stmt->bind_param('iis', $veiculoId, $portas, $combustivel);
                } elseif ($tipo === 'moto') {
                    $stmt = $conexao->prepare('INSERT INTO moto (frota_id, cilindradas) VALUES (?, ?)');
                    $stmt->bind_param('ii', $veiculoId, $cilindradas);
                } else { //caminhao, claro
                    $stmt = $conexao->prepare('INSERT INTO caminhao (frota_id, eixo, cargas_kg) VALUES (?, ?, ?)');
                    $stmt->bind_param('iid', $veiculoId, $eixo, $cargasKg);
                }
                $stmt->execute();
                $stmt->close();
                $conexao->commit();

                header('Location: index.php?' . ($id === null ? 'salvo=1' : 'atualizado=1'));
                exit;
            } catch (mysqli_sql_exception $erro) {
                $conexao->rollback();
                error_log('EZfrota: falha ao salvar veículo: ' . $erro->getMessage());
                $mensagem = $erro->getCode() === 1062
                    ? 'Já existe um veículo com esta placa.'
                    : 'Não foi possível salvar. Tente novamente.';
                $tipoMensagem = 'erro';
                $abrirFormulario = true;
            }
        }
    }
}

try {
    $resultado = $conexao->query(
        "SELECT f.id, f.placa, f.marca, f.modelo, f.ano, f.km, f.status,
                CASE
                    WHEN ca.frota_id IS NOT NULL THEN 'carro'
                    WHEN mo.frota_id IS NOT NULL THEN 'moto'
                    WHEN ca2.frota_id IS NOT NULL THEN 'caminhao'
                    ELSE 'carro'
                END AS tipo,
                ca.portas, ca.combustivel, mo.cilindradas, ca2.eixo, ca2.cargas_kg
         FROM frota f
         LEFT JOIN carro ca ON ca.frota_id = f.id
         LEFT JOIN moto mo ON mo.frota_id = f.id
         LEFT JOIN caminhao ca2 ON ca2.frota_id = f.id
         ORDER BY f.id DESC"
    );
    $veiculos = $resultado->fetch_all(MYSQLI_ASSOC);
    $resultado->free();
} catch (mysqli_sql_exception $erro) {
    error_log('EZfrota: falha ao consultar frota: ' . $erro->getMessage());
    $falhaConsulta = true;
}

$totalVeiculos = count($veiculos);
$disponiveis = 0;
$emUso = 0;
$emManutencao = 0;
foreach ($veiculos as $veiculo) {
    if ($veiculo['status'] === 'DISPONIVEL') {
        $disponiveis++;
    } elseif ($veiculo['status'] === 'EM USO') {
        $emUso++;
    } elseif ($veiculo['status'] === 'MANUTENCAO') {
        $emManutencao++;
    }
}

?>


<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f7f6">
    <title>Frota | EZfrota</title>
    <link rel="stylesheet" href="style/index.css">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="index.php" aria-label="EZfrota, início">
                <span class="brand-mark" aria-hidden="true">E</span>
                <span>EZ<span class="brand-light">frota</span></span>
            </a>

            <div class="sidebar-label">MENU PRINCIPAL</div>
            <nav class="navigation" aria-label="Menu principal">
                <a class="nav-link active" href="index.php" aria-current="page">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6"/></svg>
                    <span>Visão geral</span>
                </a>
                <a class="nav-link" href="#lista-veiculos">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h18M3 12h18M3 17h18"/><circle cx="6" cy="7" r=".7"/><circle cx="6" cy="12" r=".7"/><circle cx="6" cy="17" r=".7"/></svg>
                    <span>Veículos</span>
                    <span class="nav-count"><?= $totalVeiculos ?></span>
                </a>
            </nav>

            <div class="sidebar-bottom">
                <div class="help-card">
                    <span class="help-icon" aria-hidden="true">?</span>
                    <strong>Precisa de ajuda?</strong>
                    <span>Gerencie sua frota com facilidade.</span>
                </div>
                <a class="sidebar-footer" href="login.php">
                    <span class="avatar">EZ</span>
                    <span class="account-name">Sua empresa<small>Painel de gestão</small></span>
                    <span class="account-arrow" aria-hidden="true">↗</span>
                </a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="breadcrumb"><span>Painel</span><span class="breadcrumb-separator">/</span><strong>Visão geral</strong></div>
                <div class="topbar-right">
                    <span class="today-date"><?= $escape(date('d/m/Y')) ?></span>
                    <span class="topbar-avatar" aria-hidden="true">EZ</span>
                </div>
            </header>

            <div class="page-content">
                <section class="page-heading">
                    <div>
                        <p class="eyebrow">CONTROLE DE FROTA</p>
                        <h1>Visão geral</h1>
                        <p class="page-subtitle">Acompanhe e gerencie os veículos da sua operação.</p>
                    </div>
                    <button class="button button-primary" type="button" id="adicionar-veiculo">
                        <span class="button-plus" aria-hidden="true">+</span>
                        Adicionar veículo
                    </button>
                </section>

                <?php if ($mensagem !== ''): ?>
                    <div class="notice notice-<?= $escape($tipoMensagem) ?>" role="status">
                        <span class="notice-dot" aria-hidden="true"></span>
                        <?= $escape($mensagem) ?>
                        <button class="notice-close" type="button" aria-label="Fechar aviso">×</button>
                    </div>
                <?php endif; ?>

                <section class="stats-grid" aria-label="Resumo da frota">
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Total de veículos</span><span class="stat-icon icon-blue" aria-hidden="true">↗</span></div>
                        <div class="stat-value"><?= $totalVeiculos ?></div>
                        <div class="stat-foot"><span class="stat-foot-muted">Veículos cadastrados</span></div>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Disponíveis</span><span class="stat-icon icon-green" aria-hidden="true">✓</span></div>
                        <div class="stat-value"><?= $disponiveis ?></div>
                        <div class="stat-foot"><span class="status-pip pip-green"></span><span class="stat-foot-muted">Prontos para uso</span></div>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Em operação</span><span class="stat-icon icon-amber" aria-hidden="true">↗</span></div>
                        <div class="stat-value"><?= $emUso ?></div>
                        <div class="stat-foot"><span class="status-pip pip-amber"></span><span class="stat-foot-muted">Em uso no momento</span></div>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Em manutenção</span><span class="stat-icon icon-red" aria-hidden="true">!</span></div>
                        <div class="stat-value"><?= $emManutencao ?></div>
                        <div class="stat-foot"><span class="status-pip pip-red"></span><span class="stat-foot-muted">Precisam de atenção</span></div>
                    </article>
                </section>

                <section class="fleet-panel" id="lista-veiculos">
                    <div class="panel-heading">
                        <div>
                            <h2>Veículos da frota</h2>
                            <p>Consulte os veículos cadastrados.</p>
                        </div>
                        <span class="result-count"><?= $totalVeiculos ?> <?= $totalVeiculos === 1 ? 'veículo' : 'veículos' ?></span>
                    </div>

                    <div class="table-toolbar">
                        <label class="search-box">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                            <input type="search" id="busca-veiculo" placeholder="Buscar por placa, marca ou modelo..." aria-label="Buscar veículo">
                            <kbd>/</kbd>
                        </label>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>VEÍCULO</th>
                                    <th>PLACA</th>
                                    <th>TIPO</th>
                                    <th>ANO</th>
                                    <th>QUILOMETRAGEM</th>
                                    <th>STATUS</th>
                                    <th><span class="sr-only">Ações</span></th>
                                </tr>
                            </thead>
                            <tbody id="veiculos-tbody">
                                <?php foreach ($veiculos as $veiculo): ?>
                                    <tr
                                        data-busca="<?= $escape(strtolower($veiculo['placa'] . ' ' . $veiculo['marca'] . ' ' . $veiculo['modelo'])) ?>"
                                    >
                                        <td>
                                            <div class="vehicle-cell">
                                                <span class="vehicle-icon" aria-hidden="true">
                                                    <?php if ($veiculo['tipo'] === 'moto'): ?>
                                                        <svg viewBox="0 0 24 24"><circle cx="6" cy="17" r="3"/><circle cx="18" cy="17" r="3"/><path d="m6 17 4-7h4l4 7m-8-7-2-2H6m8 2 2-2h2"/></svg>
                                                    <?php elseif ($veiculo['tipo'] === 'caminhao'): ?>
                                                        <svg viewBox="0 0 24 24"><path d="M3 6h11v11H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg>
                                                    <?php else: ?>
                                                        <svg viewBox="0 0 24 24"><path d="m5 11 1.5-4h11L19 11l2 2v5h-2M5 18H3v-5l2-2m0 0h14M7 18h10"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/></svg>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="vehicle-name"><?= $escape($veiculo['marca'] . ' ' . $veiculo['modelo']) ?><small><?= $veiculo['tipo'] === 'moto' ? 'Moto' : ($veiculo['tipo'] === 'caminhao' ? 'Caminhão' : 'Carro') ?></small></span>
                                            </div>
                                        </td>
                                        <td><span class="plate"><?= $escape($veiculo['placa']) ?></span></td>
                                        <td><?= $veiculo['tipo'] === 'moto' ? 'Moto' : ($veiculo['tipo'] === 'caminhao' ? 'Caminhão' : 'Carro') ?></td>
                                        <td><?= $escape($veiculo['ano']) ?></td>
                                        <td><?= number_format((int) $veiculo['km'], 0, ',', '.') ?> <span class="unit">km</span></td>
                                        <td><span class="status-badge status-<?= $escape(strtolower(str_replace(' ', '-', $veiculo['status']))) ?>"><span></span><?= $veiculo['status'] === 'EM USO' ? 'Em uso' : ($veiculo['status'] === 'MANUTENCAO' ? 'Manutenção' : 'Disponível') ?></span></td>
                                        <td>
                                            <div class="row-actions">
                                                <button
                                                    class="icon-button editar-veiculo"
                                                    type="button"
                                                    aria-label="Editar <?= $escape($veiculo['marca'] . ' ' . $veiculo['modelo']) ?>"
                                                    title="Editar"
                                                    data-id="<?= $escape($veiculo['id']) ?>"
                                                    data-tipo="<?= $escape($veiculo['tipo']) ?>"
                                                    data-placa="<?= $escape($veiculo['placa']) ?>"
                                                    data-marca="<?= $escape($veiculo['marca']) ?>"
                                                    data-modelo="<?= $escape($veiculo['modelo']) ?>"
                                                    data-ano="<?= $escape($veiculo['ano']) ?>"
                                                    data-km="<?= $escape($veiculo['km']) ?>"
                                                    data-status="<?= $escape($veiculo['status']) ?>"
                                                    data-portas="<?= $escape($veiculo['portas'] ?? '') ?>"
                                                    data-combustivel="<?= $escape($veiculo['combustivel'] ?? '') ?>"
                                                    data-cilindradas="<?= $escape($veiculo['cilindradas'] ?? '') ?>"
                                                    data-eixo="<?= $escape($veiculo['eixo'] ?? '') ?>"
                                                    data-cargas-kg="<?= $escape($veiculo['cargas_kg'] ?? '') ?>"
                                                >
                                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10L4 20Z"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$veiculos): ?>
                                    <tr class="empty-row"><td colspan="7">
                                        <div class="empty-state">
                                            <span class="empty-icon" aria-hidden="true">↗</span>
                                            <strong><?= $falhaConsulta ? 'Não foi possível carregar os veículos' : 'Sua frota começa aqui' ?></strong>
                                            <span><?= $falhaConsulta ? 'Atualize a página para tentar novamente.' : 'Adicione o primeiro veículo para começar a acompanhar sua operação.' ?></span>
                                            <?php if (!$falhaConsulta): ?>
                                                <button class="button button-secondary" type="button" data-abrir-formulario>Adicionar primeiro veículo</button>
                                            <?php endif; ?>
                                        </div>
                                    </td></tr>
                                <?php endif; ?>
                                <tr class="empty-row no-results" id="sem-resultados" hidden><td colspan="7">
                                    <div class="empty-state compact-empty"><strong>Nenhum veículo encontrado</strong><span>Tente ajustar a busca ou o filtro de status.</span></div>
                                </td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
                <footer class="page-footer">EZfrota <span>·</span> Gestão simples para uma frota em movimento.</footer>
            </div>
        </main>
    </div>

    <dialog class="vehicle-dialog" id="veiculo-dialog">
        <form method="post" id="veiculo-form">
            <input type="hidden" name="acao" id="veiculo-acao" value="salvar">
            <input type="hidden" name="id" id="veiculo-id" value="<?= $escape($formulario['id']) ?>">
            <div class="dialog-heading">
                <div><p class="eyebrow">CADASTRO DE FROTA</p><h2 id="dialog-titulo"><?= $formulario['id'] !== '' ? 'Editar veículo' : 'Adicionar veículo' ?></h2><p>Preencha as informações do veículo.</p></div>
                <button class="dialog-close" type="button" aria-label="Fechar">×</button>
            </div>
            <div class="form-grid">
                <label class="field field-full">Tipo de veículo
                    <select name="tipo" id="veiculo-tipo" required>
                        <option value="carro" <?= $formulario['tipo'] === 'carro' ? 'selected' : '' ?>>Carro</option>
                        <option value="moto" <?= $formulario['tipo'] === 'moto' ? 'selected' : '' ?>>Moto</option>
                        <option value="caminhao" <?= $formulario['tipo'] === 'caminhao' ? 'selected' : '' ?>>Caminhão</option>
                    </select>
                </label>
                <label class="field">Placa
                    <input type="text" name="placa" id="veiculo-placa" value="<?= $escape($formulario['placa']) ?>" maxlength="8" placeholder="ABC1D23" autocomplete="off" required>
                </label>
                <label class="field">Marca
                    <input type="text" name="marca" id="veiculo-marca" value="<?= $escape($formulario['marca']) ?>" maxlength="40" placeholder="Ex.: Toyota" required>
                </label>
                <label class="field">Modelo
                    <input type="text" name="modelo" id="veiculo-modelo" value="<?= $escape($formulario['modelo']) ?>" maxlength="50" placeholder="Ex.: Corolla" required>
                </label>
                <label class="field">Ano
                    <input type="number" name="ano" id="veiculo-ano" value="<?= $escape($formulario['ano']) ?>" min="1900" max="<?= (int) date('Y') + 1 ?>" placeholder="2024" required>
                </label>
                <label class="field">Quilometragem (km)
                    <input type="number" name="km" id="veiculo-km" value="<?= $escape($formulario['km']) ?>" min="0" placeholder="0" required>
                </label>
                <label class="field field-full">Status
                    <select name="status" id="veiculo-status" required>
                        <option value="DISPONIVEL" <?= $formulario['status'] === 'DISPONIVEL' ? 'selected' : '' ?>>Disponível</option>
                        <option value="EM USO" <?= $formulario['status'] === 'EM USO' ? 'selected' : '' ?>>Em uso</option>
                        <option value="MANUTENCAO" <?= $formulario['status'] === 'MANUTENCAO' ? 'selected' : '' ?>>Manutenção</option>
                    </select>
                </label>
                <div class="type-fields field-full" data-type-fields="carro">
                    <label class="field">Portas
                        <select name="portas" id="veiculo-portas">
                            <?php foreach ([2, 3, 4, 5] as $portas): ?>
                                <option value="<?= $portas ?>" <?= (string) $formulario['portas'] === (string) $portas ? 'selected' : '' ?>><?= $portas ?> portas</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">Combustível
                        <select name="combustivel" id="veiculo-combustivel">
                            <?php foreach (['gasolina' => 'Gasolina', 'etanol' => 'Etanol', 'flex' => 'Flex', 'diesel' => 'Diesel', 'eletrico' => 'Elétrico', 'hibrido' => 'Híbrido'] as $valor => $rotulo): ?>
                                <option value="<?= $escape($valor) ?>" <?= $formulario['combustivel'] === $valor ? 'selected' : '' ?>><?= $escape($rotulo) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <div class="type-fields field-full" data-type-fields="moto" hidden>
                    <label class="field">Cilindradas (cc)
                        <input type="number" name="cilindradas" id="veiculo-cilindradas" value="<?= $escape($formulario['cilindradas']) ?>" min="1" placeholder="Ex.: 160">
                    </label>
                </div>
                <div class="type-fields field-full" data-type-fields="caminhao" hidden>
                    <label class="field">Eixos
                        <input type="number" name="eixo" id="veiculo-eixo" value="<?= $escape($formulario['eixo']) ?>" min="1" placeholder="Ex.: 2">
                    </label>
                    <label class="field">Capacidade de carga (kg)
                        <input type="number" name="cargas_kg" id="veiculo-cargas" value="<?= $escape($formulario['cargas_kg']) ?>" min="0.01" step="0.01" placeholder="Ex.: 5000">
                    </label>
                </div>
            </div>
            <div class="dialog-actions">
                <button class="button button-secondary delete-vehicle-button" type="submit" id="excluir-veiculo" formnovalidate hidden>Excluir veículo</button>
                <button class="button button-secondary dialog-cancel" type="button">Cancelar</button>
                <button class="button button-primary" type="submit" id="salvar-veiculo"><?= $formulario['id'] !== '' ? 'Salvar alterações' : 'Salvar veículo' ?></button>
            </div>
        </form>
    </dialog>

    <script>
        (() => {
            const dialog = document.getElementById('veiculo-dialog');
            const form = document.getElementById('veiculo-form');
            const tipo = document.getElementById('veiculo-tipo');
            const acao = document.getElementById('veiculo-acao');
            const botaoExcluir = document.getElementById('excluir-veiculo');
            const busca = document.getElementById('busca-veiculo');
            const linhas = [...document.querySelectorAll('#veiculos-tbody tr[data-busca]')];
            const semResultados = document.getElementById('sem-resultados');

            const atualizarCamposTipo = () => {
                document.querySelectorAll('[data-type-fields]').forEach((grupo) => {
                    const ativo = grupo.dataset.typeFields === tipo.value;
                    grupo.hidden = !ativo;
                    grupo.querySelectorAll('input, select').forEach((campo) => {
                        campo.disabled = !ativo;
                        campo.required = ativo;
                    });
                });
            };

            const abrirFormulario = (dados = {}) => {
                form.reset();
                acao.value = 'salvar';
                document.getElementById('veiculo-id').value = dados.id || '';
                document.getElementById('veiculo-placa').value = dados.placa || '';
                document.getElementById('veiculo-marca').value = dados.marca || '';
                document.getElementById('veiculo-modelo').value = dados.modelo || '';
                document.getElementById('veiculo-ano').value = dados.ano || '';
                document.getElementById('veiculo-km').value = dados.km || '0';
                document.getElementById('veiculo-status').value = dados.status || 'DISPONIVEL';
                document.getElementById('veiculo-portas').value = dados.portas || '4';
                document.getElementById('veiculo-combustivel').value = dados.combustivel || 'flex';
                document.getElementById('veiculo-cilindradas').value = dados.cilindradas || '';
                document.getElementById('veiculo-eixo').value = dados.eixo || '';
                document.getElementById('veiculo-cargas').value = dados.cargasKg || '';
                document.getElementById('dialog-titulo').textContent = dados.id ? 'Editar veículo' : 'Adicionar veículo';
                document.getElementById('salvar-veiculo').textContent = dados.id ? 'Salvar alterações' : 'Salvar veículo';
                botaoExcluir.hidden = !dados.id;
                tipo.value = dados.tipo || 'carro';
                atualizarCamposTipo();
                dialog.showModal();
                document.getElementById('veiculo-placa').focus();
            };

            document.getElementById('adicionar-veiculo').addEventListener('click', () => abrirFormulario());
            document.querySelectorAll('[data-abrir-formulario]').forEach((botao) => {
                botao.addEventListener('click', () => abrirFormulario());
            });
            document.querySelectorAll('.editar-veiculo').forEach((botao) => {
                botao.addEventListener('click', () => abrirFormulario({
                    id: botao.dataset.id,
                    tipo: botao.dataset.tipo,
                    placa: botao.dataset.placa,
                    marca: botao.dataset.marca,
                    modelo: botao.dataset.modelo,
                    ano: botao.dataset.ano,
                    km: botao.dataset.km,
                    status: botao.dataset.status,
                    portas: botao.dataset.portas,
                    combustivel: botao.dataset.combustivel,
                    cilindradas: botao.dataset.cilindradas,
                    eixo: botao.dataset.eixo,
                    cargasKg: botao.dataset.cargasKg,
                }));
            });
            botaoExcluir.addEventListener('click', (evento) => {
                if (!window.confirm('Tem certeza que deseja excluir este veículo? Essa ação não pode ser desfeita.')) {
                    evento.preventDefault();
                    return;
                }

                acao.value = 'excluir';
            });
            tipo.addEventListener('change', atualizarCamposTipo);
            document.querySelectorAll('.dialog-close, .dialog-cancel').forEach((botao) => {
                botao.addEventListener('click', () => dialog.close());
            });
            dialog.addEventListener('click', (evento) => {
                if (evento.target === dialog) dialog.close();
            });

            const filtrar = () => {
                const termo = busca.value.trim().toLocaleLowerCase('pt-BR');
                let visiveis = 0;
                linhas.forEach((linha) => {
                    const corresponde = linha.dataset.busca.includes(termo);
                    linha.hidden = !corresponde;
                    if (corresponde) visiveis++;
                });
                semResultados.hidden = linhas.length === 0 || visiveis > 0;
            };
            busca.addEventListener('input', filtrar);
            document.addEventListener('keydown', (evento) => {
                if (evento.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
                    evento.preventDefault();
                    busca.focus();
                }
                if (evento.key === 'Escape' && dialog.open) dialog.close();
            });
            document.querySelector('.notice-close')?.addEventListener('click', (evento) => {
                evento.currentTarget.closest('.notice').remove();
            });
            atualizarCamposTipo();

            <?php if ($abrirFormulario): ?>
                dialog.showModal();
            <?php endif; ?>
        })();
    </script>
</body>
</html>
