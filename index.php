<?php
declare(strict_types=1);

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$interests = [
    'participar' => 'Participar do desenvolvimento',
    'avaliar' => 'Avaliar a aplicação na minha operação',
    'novidades' => 'Receber novidades do projeto',
    'parceria' => 'Conversar sobre uma parceria',
];

$form = [
    'name' => '',
    'email' => '',
    'organization' => '',
    'role' => '',
    'interest' => '',
    'message' => '',
];
$errors = [];
$notice = '';
$noticeType = '';

if (!empty($_SESSION['flash'])) {
    $notice = (string) $_SESSION['flash']['message'];
    $noticeType = (string) $_SESSION['flash']['type'];
    unset($_SESSION['flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $field => $value) {
        $form[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string) $_SESSION['csrf_token'], $submittedToken)) {
        $errors['form'] = 'Sua sessão expirou. Atualize a página e tente novamente.';
    }

    if ($form['name'] === '' || mb_strlen($form['name']) > 120) {
        $errors['name'] = 'Informe seu nome (até 120 caracteres).';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 190) {
        $errors['email'] = 'Informe um e-mail válido.';
    }
    if (mb_strlen($form['organization']) > 160) {
        $errors['organization'] = 'Use até 160 caracteres para a organização.';
    }
    if (mb_strlen($form['role']) > 120) {
        $errors['role'] = 'Use até 120 caracteres para o cargo ou área.';
    }
    if (!array_key_exists($form['interest'], $interests)) {
        $errors['interest'] = 'Selecione como gostaria de se conectar ao projeto.';
    }
    if ($form['message'] === '' || mb_strlen($form['message']) > 2000) {
        $errors['message'] = 'Conte um pouco sobre seu interesse (até 2.000 caracteres).';
    }
    if (($_POST['consent'] ?? '') !== 'yes') {
        $errors['consent'] = 'É necessário autorizar o uso dos dados para responder a esta solicitação.';
    }

    if (!$errors) {
        try {
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $port = getenv('DB_PORT') ?: '3306';
            $database = getenv('DB_NAME') ?: 'multi_torque';
            $username = getenv('DB_USER') ?: 'root';
            $password = getenv('DB_PASSWORD') ?: '';

            $pdo = new PDO(
                "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );

            $statement = $pdo->prepare(
                'INSERT INTO requests (name, email, organization, role, interest, message, consent)
                 VALUES (:name, :email, :organization, :role, :interest, :message, :consent)'
            );
            $statement->execute([
                'name' => $form['name'],
                'email' => $form['email'],
                'organization' => $form['organization'] ?: null,
                'role' => $form['role'] ?: null,
                'interest' => $form['interest'],
                'message' => $form['message'],
                'consent' => 1,
            ]);

            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Solicitação recebida. Obrigado por acompanhar o desenvolvimento do MULTI TORQUE.',
            ];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '#contato');
            exit;
        } catch (PDOException $exception) {
            error_log('MULTI TORQUE form submission failed: ' . $exception->getMessage());
            $notice = 'Não foi possível registrar sua solicitação agora. Tente novamente mais tarde.';
            $noticeType = 'error';
        }
    } else {
        $notice = 'Revise os campos indicados e tente novamente.';
        $noticeType = 'error';
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111315">
    <meta name="description" content="Conheça o MULTI TORQUE: um protótipo em desenvolvimento para ampliar o acesso a fixadores em espaços reduzidos na manutenção industrial e mineral.">
    <title>MULTI TORQUE — Acesso mecânico em novos ângulos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="script.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>
    <header class="site-header" id="topo">
        <div class="container nav-wrap">
            <a class="brand" href="#topo" aria-label="MULTI TORQUE, início">
                <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
                <span class="brand-name">MULTI<span>TORQUE</span><small>SISTEMA ARTICULADO DE ACESSO MECÂNICO</small></span>
            </a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Abrir menu">
                <span></span><span></span>
            </button>
            <nav class="primary-nav" id="primary-nav" aria-label="Navegação principal">
                <a href="#desafio">O desafio</a>
                <a href="#solucao">A solução</a>
                <a href="#desenvolvimento">Desenvolvimento</a>
                <a href="#viabilidade">Viabilidade</a>
                <a class="nav-cta" href="#contato">Conecte-se <span aria-hidden="true">↗</span></a>
            </nav>
        </div>
    </header>

    <main id="conteudo">
        <section class="hero">
            <div class="hero-image" role="img" aria-label="Ambiente industrial com estrutura metálica e equipamentos de manutenção"></div>
            <div class="hero-shade"></div>
            <div class="container hero-content">
                <p class="eyebrow"><span class="eyebrow-line"></span> ENGENHARIA PARA ACESSOS COMPLEXOS</p>
                <h1>O acesso que faltava para a <span>manutenção industrial.</span></h1>
                <p class="hero-copy">Uma nova perspectiva para alcançar elementos de fixação em espaços onde as ferramentas convencionais não chegam.</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="#solucao">Conheça o conceito <span aria-hidden="true">↘</span></a>
                    <a class="text-link" href="#desafio">Entenda o desafio <span aria-hidden="true">→</span></a>
                </div>
                <div class="hero-note"><span class="status-dot"></span> PROTÓTIPO EM DESENVOLVIMENTO <span class="note-divider">/</span> CONCEITO DE ENGENHARIA</div>
            </div>
            <div class="hero-index" aria-hidden="true"><span>01</span> / 05</div>
            <a class="scroll-cue" href="#desafio"><span></span> ROLE PARA EXPLORAR</a>
        </section>

        <section class="intro section-pad" id="desafio">
            <div class="container intro-grid">
                <div class="section-heading reveal">
                    <p class="eyebrow"><span class="eyebrow-line"></span> 01 / O DESAFIO</p>
                    <h2>Quando o espaço limita<br>o trabalho bem-feito.</h2>
                </div>
                <div class="intro-copy reveal">
                    <p class="lead">Na manutenção de máquinas e equipamentos de extração mineral, chegar ao fixador pode ser tão desafiador quanto a própria intervenção.</p>
                    <p>Estruturas próximas, componentes obstrutivos e acessos estreitos dificultam o posicionamento de ferramentas convencionais. O resultado é uma tarefa mais exigente para a equipe e uma oportunidade clara para pensar em novas soluções de acesso.</p>
                    <a class="text-link dark-link" href="#solucao">Uma abordagem diferente <span aria-hidden="true">→</span></a>
                </div>
            </div>
            <div class="container challenge-strip reveal">
                <div class="challenge-image" role="img" aria-label="Detalhe de equipamento mecânico industrial em ambiente de oficina"></div>
                <div class="challenge-card">
                    <span class="card-number">01 — 03</span>
                    <h3>O fixador está lá.<br>O caminho, nem sempre.</h3>
                    <p>Em pontos confinados ou fora do eixo de acesso, a geometria do conjunto pode impedir a aplicação direta da ferramenta.</p>
                    <span class="card-rule"></span>
                </div>
                <div class="challenge-caption">ACESSO RESTRITO <span>·</span> MANUTENÇÃO MECÂNICA</div>
            </div>
        </section>

        <section class="solution section-pad" id="solucao">
            <div class="container">
                <div class="solution-top">
                    <div class="section-heading reveal">
                        <p class="eyebrow"><span class="eyebrow-line"></span> 02 / A PROPOSTA</p>
                        <h2>Flexibilidade para<br>mudar o ângulo.</h2>
                    </div>
                    <p class="solution-summary reveal">O MULTI TORQUE é o conceito de uma chave mecânica com múltiplas juntas universais articuladas e sistema de catraca, pensado para levar o movimento até fixadores de acesso difícil.</p>
                </div>

                <div class="concept-panel reveal">
                    <div class="concept-meta"><span>ESTUDO CONCEITUAL</span><span>VISTA ILUSTRATIVA — NÃO EXECUTIVA</span></div>
                    <div class="concept-art">
                        <div class="concept-glow"></div>
                        <svg class="tool-illustration" viewBox="0 0 980 420" role="img" aria-labelledby="tool-title tool-desc">
                            <title id="tool-title">Ilustração conceitual do sistema MULTI TORQUE</title>
                            <desc id="tool-desc">Uma chave mecânica alongada com cabo, juntas universais articuladas e cabeça de catraca em uma trajetória angular.</desc>
                            <defs>
                                <linearGradient id="metal" x1="0" x2="0.9" y1="0" y2="1">
                                    <stop offset="0" stop-color="#f0f2f1"/>
                                    <stop offset=".22" stop-color="#737b7d"/>
                                    <stop offset=".5" stop-color="#d0d4d3"/>
                                    <stop offset=".77" stop-color="#535a5c"/>
                                    <stop offset="1" stop-color="#a8aeae"/>
                                </linearGradient>
                                <linearGradient id="handle" x1="0" x2="1">
                                    <stop stop-color="#e4a91d"/>
                                    <stop offset=".5" stop-color="#f5c13c"/>
                                    <stop offset="1" stop-color="#c58613"/>
                                </linearGradient>
                                <filter id="soft-shadow" x="-30%" y="-100%" width="160%" height="300%">
                                    <feGaussianBlur stdDeviation="9"/>
                                </filter>
                            </defs>
                            <ellipse cx="474" cy="279" rx="330" ry="24" fill="#000" opacity=".58" filter="url(#soft-shadow)"/>
                            <g class="tool-body">
                                <path d="M142 259 L426 259" stroke="#181b1c" stroke-width="31" stroke-linecap="round"/>
                                <path d="M142 253 L426 253" stroke="url(#handle)" stroke-width="20" stroke-linecap="round"/>
                                <path d="M141 245 L141 261" stroke="#25292a" stroke-width="35" stroke-linecap="round"/>
                                <path d="M131 242 L131 263" stroke="#f1b729" stroke-width="23" stroke-linecap="round"/>
                                <path d="M426 245 L426 262" stroke="#9fa5a5" stroke-width="28" stroke-linecap="round"/>
                                <path d="M421 243 L421 263" stroke="#d7dbda" stroke-width="18" stroke-linecap="round"/>
                                <circle cx="451" cy="253" r="22" fill="url(#metal)" stroke="#33393a" stroke-width="7"/>
                                <circle cx="451" cy="253" r="8" fill="#262b2c"/>
                                <path d="M464 239 L504 199" fill="none" stroke="#414849" stroke-width="21" stroke-linecap="round"/>
                                <path d="M464 235 L504 195" fill="none" stroke="url(#metal)" stroke-width="13" stroke-linecap="round"/>
                                <circle cx="510" cy="190" r="22" fill="url(#metal)" stroke="#33393a" stroke-width="7"/>
                                <circle cx="510" cy="190" r="8" fill="#262b2c"/>
                                <path d="M526 181 L567 181" fill="none" stroke="#42494a" stroke-width="20" stroke-linecap="round"/>
                                <path d="M526 177 L567 177" fill="none" stroke="url(#metal)" stroke-width="12" stroke-linecap="round"/>
                                <circle cx="574" cy="177" r="22" fill="url(#metal)" stroke="#33393a" stroke-width="7"/>
                                <circle cx="574" cy="177" r="8" fill="#262b2c"/>
                                <path d="M594 177 L676 177" fill="none" stroke="#42494a" stroke-width="20" stroke-linecap="round"/>
                                <path d="M594 173 L676 173" fill="none" stroke="url(#metal)" stroke-width="12" stroke-linecap="round"/>
                                <path d="M679 177 L723 177" fill="none" stroke="#bcc1c0" stroke-width="17" stroke-linecap="round"/>
                                <circle cx="738" cy="177" r="35" fill="#252a2b" stroke="#d0d4d3" stroke-width="9"/>
                                <circle cx="738" cy="177" r="19" fill="#92999a" stroke="#303637" stroke-width="5"/>
                                <path d="M737 143 C754 127 782 132 792 148 L807 171 Q813 180 805 187 L791 197 L776 185 L786 174 L773 159 Q765 151 753 158" fill="#b9bfbe" stroke="#343a3b" stroke-width="7" stroke-linejoin="round"/>
                                <path d="M736 212 L736 235" stroke="#d0d4d3" stroke-width="12" stroke-linecap="round"/>
                                <path d="M722 236 L750 236 L746 248 L726 248 Z" fill="#e1e4e3" stroke="#3b4142" stroke-width="4"/>
                            </g>
                            <g class="callout">
                                <path d="M252 138 L252 216" stroke="#f0b52c" stroke-width="1.5" stroke-dasharray="4 5"/>
                                <circle cx="252" cy="224" r="4" fill="#f0b52c"/>
                                <text x="252" y="126" text-anchor="middle">CABO DE ACIONAMENTO</text>
                                <path d="M509 101 L509 158" stroke="#f0b52c" stroke-width="1.5" stroke-dasharray="4 5"/>
                                <circle cx="509" cy="166" r="4" fill="#f0b52c"/>
                                <text x="509" y="88" text-anchor="middle">JUNTAS UNIVERSAIS</text>
                                <path d="M738 271 L738 220" stroke="#f0b52c" stroke-width="1.5" stroke-dasharray="4 5"/>
                                <circle cx="738" cy="212" r="4" fill="#f0b52c"/>
                                <text x="738" y="291" text-anchor="middle">CABEÇA COM CATRACA</text>
                            </g>
                        </svg>
                        <div class="concept-axis" aria-hidden="true"><span>X</span><span>Y</span><span>Z</span></div>
                    </div>
                    <div class="concept-footer"><span>DESENHO ESQUEMÁTICO PARA COMUNICAÇÃO DO CONCEITO</span><span>GEOMETRIA E COMPONENTES SUJEITOS A ESTUDO</span></div>
                </div>
                <div class="feature-grid">
                    <article class="feature-card reveal"><span class="feature-index">01</span><span class="feature-icon" aria-hidden="true">↗</span><h3>Acesso articulado</h3><p>Juntas universais para explorar trajetórias diferentes do eixo direto.</p></article>
                    <article class="feature-card reveal"><span class="feature-index">02</span><span class="feature-icon" aria-hidden="true">⌁</span><h3>Ergonomia em foco</h3><p>Conceito pensado para facilitar o posicionamento em áreas restritas.</p></article>
                    <article class="feature-card reveal"><span class="feature-index">03</span><span class="feature-icon" aria-hidden="true">◷</span><h3>Eficiência potencial</h3><p>Investiga maneiras de tornar o acesso ao fixador mais prático.</p></article>
                    <article class="feature-card reveal"><span class="feature-index">04</span><span class="feature-icon" aria-hidden="true">⤢</span><h3>Versatilidade</h3><p>Uma configuração articulada para diferentes pontos de manutenção.</p></article>
                    <article class="feature-card reveal"><span class="feature-index">05</span><span class="feature-icon" aria-hidden="true">◇</span><h3>Economia a avaliar</h3><p>Busca reduzir obstáculos na intervenção; benefícios serão avaliados.</p></article>
                    <article class="feature-card reveal"><span class="feature-index">06</span><span class="feature-icon" aria-hidden="true">+</span><h3>Segurança em projeto</h3><p>Resistência e uso seguro são requisitos a validar antes de qualquer aplicação.</p></article>
                </div>
            </div>
        </section>

        <section class="development section-pad" id="desenvolvimento">
            <div class="container">
                <div class="development-head">
                    <div class="section-heading reveal">
                        <p class="eyebrow"><span class="eyebrow-line"></span> 03 / CAMINHO DE DESENVOLVIMENTO</p>
                        <h2>Do conceito à<br>validação responsável.</h2>
                    </div>
                    <p class="development-note reveal">O projeto está em fase de desenvolvimento. As etapas abaixo descrevem o caminho planejado — não resultados concluídos.</p>
                </div>
                <div class="timeline">
                    <article class="timeline-step reveal"><span class="timeline-num">01</span><span class="timeline-mark"></span><h3>Requisitos</h3><p>Mapear cenários de acesso, necessidades de manutenção e restrições de uso.</p><span class="step-tag">LEVANTAMENTO</span></article>
                    <article class="timeline-step reveal"><span class="timeline-num">02</span><span class="timeline-mark"></span><h3>Projeto mecânico</h3><p>Estudar geometria, juntas, materiais e integração do sistema de catraca.</p><span class="step-tag">ESTUDO</span></article>
                    <article class="timeline-step reveal"><span class="timeline-num">03</span><span class="timeline-mark"></span><h3>Protótipo</h3><p>Desenvolver e ajustar um protótipo para investigar montagem e operação.</p><span class="step-tag">DESENVOLVIMENTO</span></article>
                    <article class="timeline-step reveal"><span class="timeline-num">04</span><span class="timeline-mark"></span><h3>Validação</h3><p>Planejar verificações de resistência, transmissão e condições de uso.</p><span class="step-tag">A VALIDAR</span></article>
                </div>
            </div>
        </section>

        <section class="feasibility section-pad" id="viabilidade">
            <div class="container feasibility-grid">
                <div class="feasibility-copy reveal">
                    <p class="eyebrow"><span class="eyebrow-line"></span> 04 / VIABILIDADE TÉCNICA</p>
                    <h2>Uma ideia promissora.<br><span>Precisão antes da promessa.</span></h2>
                    <p>Viabilidade depende de projeto, seleção de componentes e verificações em condições controladas. Por isso, o MULTI TORQUE não divulga capacidades de torque, amplitudes de articulação ou desempenho ainda não medidos.</p>
                    <div class="budget-callout">
                        <span class="budget-label">LIMITE ORÇAMENTÁRIO DO PROJETO</span>
                        <strong>R$ 5.700,00</strong>
                        <span>Valor máximo previsto para o desenvolvimento. Custos e aquisições estão sujeitos a cotação.</span>
                    </div>
                </div>
                <div class="feasibility-list reveal">
                    <div class="feasibility-item"><span class="feasibility-icon">01</span><div><h3>Resistência mecânica</h3><p>Materiais e componentes a selecionar e avaliar.</p></div><span class="feasibility-status">EM ESTUDO</span></div>
                    <div class="feasibility-item"><span class="feasibility-icon">02</span><div><h3>Transmissão de torque</h3><p>Comportamento do conjunto articulado a verificar.</p></div><span class="feasibility-status">A VALIDAR</span></div>
                    <div class="feasibility-item"><span class="feasibility-icon">03</span><div><h3>Amplitude das articulações</h3><p>Ângulos úteis dependem da geometria e da aplicação.</p></div><span class="feasibility-status">A DEFINIR</span></div>
                    <div class="feasibility-item"><span class="feasibility-icon">04</span><div><h3>Sistema de catraca</h3><p>Integração e operação fazem parte do estudo.</p></div><span class="feasibility-status">EM ESTUDO</span></div>
                    <p class="disclaimer">Protótipo em desenvolvimento. Não utilizar como ferramenta operacional nem presumir certificação, capacidade ou resultado de ensaio.</p>
                </div>
            </div>
        </section>

        <section class="audience">
            <div class="audience-photo" role="img" aria-label="Profissional trabalhando em equipamento em ambiente industrial"></div>
            <div class="audience-overlay"></div>
            <div class="container audience-content reveal">
                <p class="eyebrow"><span class="eyebrow-line"></span> PARA QUEM FAZ A OPERAÇÃO ACONTECER</p>
                <h2>Feito para ouvir<br>quem vive a manutenção.</h2>
                <p>Uma proposta em desenvolvimento para profissionais de manutenção, equipes de engenharia, operações industriais e empresas do setor de mineração.</p>
                <a class="button button-outline" href="#contato">Vamos conversar <span aria-hidden="true">↗</span></a>
            </div>
            <div class="audience-side-label">INDÚSTRIA <span>×</span> MINERAÇÃO</div>
        </section>

        <section class="contact section-pad" id="contato">
            <div class="container contact-grid">
                <div class="contact-copy reveal">
                    <p class="eyebrow"><span class="eyebrow-line"></span> 05 / CONECTE-SE AO PROJETO</p>
                    <h2>Transformando desafios de manutenção em <span>soluções de engenharia.</span></h2>
                    <p>Quer acompanhar o desenvolvimento, compartilhar um desafio real de acesso ou conversar sobre uma possível colaboração? Deixe seus dados para entrarmos em contato.</p>
                    <div class="contact-note"><span class="status-dot"></span> PROJETO EM DESENVOLVIMENTO <span class="note-divider">/</span> SEM PROMESSA DE DISPONIBILIDADE COMERCIAL</div>
                </div>
                <form class="contact-form reveal" action="#contato" method="post" novalidate>
                    <h3>Conte como podemos conversar.</h3>
                    <p class="form-intro">Os campos com <span aria-hidden="true">*</span> são obrigatórios.</p>
                    <?php if ($notice !== ''): ?>
                        <div class="form-notice <?= e($noticeType) ?>" role="<?= $noticeType === 'error' ? 'alert' : 'status' ?>"><?= e($notice) ?></div>
                    <?php endif; ?>
                    <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
                    <div class="form-row">
                        <label>Nome completo <span>*</span>
                            <input type="text" name="name" autocomplete="name" maxlength="120" required value="<?= e($form['name']) ?>" aria-invalid="<?= isset($errors['name']) ? 'true' : 'false' ?>">
                            <?php if (isset($errors['name'])): ?><small class="field-error"><?= e($errors['name']) ?></small><?php endif; ?>
                        </label>
                        <label>E-mail profissional <span>*</span>
                            <input type="email" name="email" autocomplete="email" maxlength="190" required value="<?= e($form['email']) ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>">
                            <?php if (isset($errors['email'])): ?><small class="field-error"><?= e($errors['email']) ?></small><?php endif; ?>
                        </label>
                    </div>
                    <div class="form-row">
                        <label>Empresa ou instituição
                            <input type="text" name="organization" autocomplete="organization" maxlength="160" value="<?= e($form['organization']) ?>">
                            <?php if (isset($errors['organization'])): ?><small class="field-error"><?= e($errors['organization']) ?></small><?php endif; ?>
                        </label>
                        <label>Cargo ou área
                            <input type="text" name="role" autocomplete="organization-title" maxlength="120" value="<?= e($form['role']) ?>">
                            <?php if (isset($errors['role'])): ?><small class="field-error"><?= e($errors['role']) ?></small><?php endif; ?>
                        </label>
                    </div>
                    <label>Como gostaria de se conectar? <span>*</span>
                        <select name="interest" required aria-invalid="<?= isset($errors['interest']) ? 'true' : 'false' ?>">
                            <option value="">Selecione uma opção</option>
                            <?php foreach ($interests as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $form['interest'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['interest'])): ?><small class="field-error"><?= e($errors['interest']) ?></small><?php endif; ?>
                    </label>
                    <label>Mensagem <span>*</span>
                        <textarea name="message" rows="4" maxlength="2000" required placeholder="Descreva brevemente seu interesse ou o desafio de acesso que gostaria de compartilhar."><?= e($form['message']) ?></textarea>
                        <?php if (isset($errors['message'])): ?><small class="field-error"><?= e($errors['message']) ?></small><?php endif; ?>
                    </label>
                    <label class="consent-label">
                        <input type="checkbox" name="consent" value="yes" required <?= ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['consent'] ?? '') === 'yes') ? 'checked' : '' ?>>
                        <span>Autorizo o uso destes dados para responder à minha solicitação. Eles não serão usados para prometer disponibilidade ou desempenho do protótipo.</span>
                    </label>
                    <?php if (isset($errors['consent'])): ?><small class="field-error consent-error"><?= e($errors['consent']) ?></small><?php endif; ?>
                    <button class="button button-primary submit-button" type="submit">Enviar solicitação <span aria-hidden="true">↗</span></button>
                    <p class="privacy-note">Envio sujeito à disponibilidade do servidor. Seus dados são armazenados para retorno sobre esta solicitação.</p>
                </form>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-main">
            <a class="brand footer-brand" href="#topo" aria-label="MULTI TORQUE, voltar ao topo">
                <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
                <span class="brand-name">MULTI<span>TORQUE</span><small>SISTEMA ARTICULADO DE ACESSO MECÂNICO</small></span>
            </a>
            <p>Engenharia começa com a pergunta certa.<br><span>O projeto está em desenvolvimento.</span></p>
            <a class="back-top" href="#topo">VOLTAR AO TOPO <span aria-hidden="true">↑</span></a>
        </div>
        <div class="container footer-bottom"><span>© <?= date('Y') ?> MULTI TORQUE — CONCEITO EM DESENVOLVIMENTO</span><span>ACESSO MECÂNICO. NOVAS POSSIBILIDADES.</span></div>
    </footer>
</body>
</html>
