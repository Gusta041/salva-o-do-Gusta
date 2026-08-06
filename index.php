<?php
session_start();

// Conexão com o banco do XAMPP
$host = 'localhost';
$db   = 'moneyball_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro de conexão: " . $e->getMessage());
}

$erro_login = '';

// Processa a validação do Formulário via Backend
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fazer_login'])) {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    // Busca o usuário no banco pelo e-mail
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    // Valida a senha cadastrada (suporta password_hash ou texto puro)
    if ($usuario && (password_verify($senha, $usuario['senha']) || $senha === $usuario['senha'])) {
        $_SESSION['usuario_id']   = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
    } else {
        $erro_login = "E-mail ou senha inválidos!";
    }
}

// Lógica de Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$esta_logado = isset($_SESSION['usuario_id']);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>VôleiHub | Marketplace de Transferências</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

  <!-- ==================== TELA DE LOGIN ==================== -->
  <!-- PHP Oculta esta div se o usuário já estiver autenticado -->
  <div id="login-screen" class="login-screen <?php echo $esta_logado ? 'hidden' : ''; ?>">
    <div class="login-card">
      <div class="login-logo">
        <i class="fas fa-volleyball"></i>
        <h1>VôleiHub</h1>
        <p>Marketplace de Transferências de Vôlei</p>
      </div>

      <!-- Envio direto para o PHP validar no Banco -->
      <form id="form-login" action="index.php" method="POST">
        <input type="hidden" name="fazer_login" value="1">

        <?php if (!empty($erro_login)): ?>
          <div style="background: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #fca5a5; padding: 10px; border-radius: 8px; font-size: 12px; margin-bottom: 16px; text-align: center;">
            <?php echo $erro_login; ?>
          </div>
        <?php endif; ?>

        <div class="form-group">
          <label>E-mail / Usuário</label>
          <input type="text" name="email" placeholder="seu@clube.com" required>
        </div>
        <div class="form-group">
          <label>Senha</label>
          <input type="password" name="senha" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn-primary btn-full">
          <i class="fas fa-sign-in-alt"></i> Entrar
        </button>
      </form>

      <p class="login-footer">Sistema conectado ao banco de dados (XAMPP)</p>
    </div>
  </div>

  <!-- ==================== TOAST ==================== -->
  <div id="toast" class="toast">
    <i class="fas fa-check-circle"></i>
    <span id="toast-msg">Ação realizada com sucesso!</span>
  </div>

  <!-- ==================== APP PRINCIPAL ==================== -->
  <!-- PHP Exibe esta div apenas se o usuário estiver autenticado -->
  <div id="app" class="app <?php echo $esta_logado ? '' : 'hidden'; ?>">

    <!-- Sidebar -->
    <aside class="sidebar">
      <div class="logo">
        <i class="fas fa-volleyball"></i>
        <span>VôleiHub</span>
      </div>

      <nav>
        <a href="#dashboard" class="nav-item active" data-section="dashboard">
          <i class="fas fa-chart-line"></i> Dashboard
        </a>
        <a href="#marketplace" class="nav-item" data-section="marketplace">
          <i class="fas fa-store"></i> Marketplace
        </a>
        <a href="#jogadores" class="nav-item" data-section="jogadores">
          <i class="fas fa-users"></i> Meus Jogadores
        </a>
        <a href="#pitch" class="nav-item" data-section="pitch">
          <i class="fas fa-paper-plane"></i> Pitch
        </a>
        <a href="#requisitos" class="nav-item" data-section="requisitos">
          <i class="fas fa-search"></i> Requisitos
        </a>
        <a href="#mensagens" class="nav-item" data-section="mensagens">
          <i class="fas fa-comments"></i> Mensagens
        </a>
      </nav>

      <div class="sidebar-footer">
        <div class="user-info">
          <div class="avatar">VC</div>
          <div>
            <strong><?php echo $_SESSION['usuario_nome'] ?? 'Vôlei Club'; ?></strong>
            <small>Diretor Esportivo</small>
          </div>
        </div>
        <a href="index.php?logout=1" class="btn-logout" title="Sair" style="display: flex; align-items: center; justify-content: center; text-decoration: none;">
          <i class="fas fa-sign-out-alt"></i>
        </a>
      </div>
    </aside>

    <!-- Conteúdo Principal -->
    <main class="main">

      <!-- Header -->
      <header class="topbar">
        <div class="search-box">
          <i class="fas fa-search"></i>
          <input type="text" name="busca_global" placeholder="Buscar jogadores, clubes ou agentes...">
        </div>

        <div class="topbar-actions">
          <div class="notification-wrapper">
            <button class="btn-icon" id="btn-notif" title="Notificações" onclick="toggleNotificacoes()">
              <i class="fas fa-bell"></i>
              <span class="badge" id="notif-badge">4</span>
            </button>

            <div id="notif-dropdown" class="notif-dropdown hidden">
              <div class="notif-header">
                <strong>Notificações</strong>
                <button onclick="marcarTodasLidas()">Marcar todas como lidas</button>
              </div>
              <div class="notif-list" id="notif-list"></div>
            </div>
          </div>

          <button class="btn-primary" onclick="document.querySelector('[data-section=pitch]').click()">
            <i class="fas fa-plus"></i> Novo Pitch
          </button>
        </div>
      </header>

      <!-- ==================== DASHBOARD ==================== -->
      <section id="dashboard" class="section active">
        <h1>Dashboard</h1>
        <p class="subtitle">Visão geral do mercado de transferências de vôlei</p>

        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-users"></i></div>
            <div>
              <h3>86</h3>
              <span>Jogadores Disponíveis</span>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon teal"><i class="fas fa-handshake"></i></div>
            <div>
              <h3>31</h3>
              <span>Interesses Ativos</span>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon gray"><i class="fas fa-paper-plane"></i></div>
            <div>
              <h3>18</h3>
              <span>Pitches Enviados</span>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-check-double"></i></div>
            <div>
              <h3>7</h3>
              <span>Negociações</span>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h2>Últimas Oportunidades</h2>
            <a href="#" class="link" onclick="document.querySelector('[data-section=marketplace]').click()">Ver todas</a>
          </div>
          <div class="table-responsive">
            <table>
              <thead>
                <tr>
                  <th>Jogador</th>
                  <th>Posição</th>
                  <th>Clube</th>
                  <th>Valor</th>
                  <th>Status</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>
                    <div class="player-cell">
                      <div class="player-avatar">FL</div>
                      <div>
                        <strong>Flávia Lima</strong>
                        <small>24 anos • Brasil</small>
                      </div>
                    </div>
                  </td>
                  <td>Ponteira</td>
                  <td>Praia Clube</td>
                  <td>R$ 180 mil</td>
                  <td><span class="badge-status available">Disponível</span></td>
                  <td><button class="btn-sm">Ver</button></td>
                </tr>
                <tr>
                  <td>
                    <div class="player-cell">
                      <div class="player-avatar">MR</div>
                      <div>
                        <strong>Marcos Ribeiro</strong>
                        <small>27 anos • Brasil</small>
                      </div>
                    </div>
                  </td>
                  <td>Central</td>
                  <td>Sesi Bauru</td>
                  <td>R$ 220 mil</td>
                  <td><span class="badge-status loan">Empréstimo</span></td>
                  <td><button class="btn-sm">Ver</button></td>
                </tr>
                <tr>
                  <td>
                    <div class="player-cell">
                      <div class="player-avatar">AC</div>
                      <div>
                        <strong>Ana Carolina</strong>
                        <small>22 anos • Brasil</small>
                      </div>
                    </div>
                  </td>
                  <td>Levantadora</td>
                  <td>Osasco</td>
                  <td>R$ 150 mil</td>
                  <td><span class="badge-status available">Disponível</span></td>
                  <td><button class="btn-sm">Ver</button></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ==================== MARKETPLACE ==================== -->
      <section id="marketplace" class="section">
        <h1>Marketplace</h1>
        <p class="subtitle">Jogadores disponíveis para transferência ou empréstimo</p>

        <div class="filters">
          <select name="filtro_posicao">
            <option value="">Todas as posições</option>
            <option value="LEV">Levantador(a)</option>
            <option value="PNT">Ponteiro(a)</option>
            <option value="OPS">Oposto(a)</option>
            <option value="CTL">Central</option>
            <option value="LIB">Líbero</option>
          </select>
          <select name="filtro_tipo">
            <option value="">Tipo de negócio</option>
            <option value="transferencia">Transferência</option>
            <option value="emprestimo">Empréstimo</option>
          </select>
          <input type="text" name="filtro_idade" placeholder="Idade máx.">
          <button class="btn-primary"><i class="fas fa-filter"></i> Filtrar</button>
        </div>

        <div class="players-grid">
          <div class="player-card">
            <div class="player-header">
              <div class="player-avatar lg">FL</div>
              <div>
                <h3>Flávia Lima</h3>
                <span>Ponteira • 24 anos</span>
              </div>
            </div>
            <div class="player-info">
              <div><span>Clube</span><strong>Praia Clube</strong></div>
              <div><span>Valor</span><strong>R$ 180 mil</strong></div>
              <div><span>Contrato</span><strong>2026</strong></div>
            </div>
            <div class="player-actions">
              <button class="btn-outline" onclick="showToast('Interesse declarado em Flávia Lima!')">Declarar Interesse</button>
              <button class="btn-primary btn-sm">Pitch</button>
            </div>
          </div>

          <div class="player-card">
            <div class="player-header">
              <div class="player-avatar lg">MR</div>
              <div>
                <h3>Marcos Ribeiro</h3>
                <span>Central • 27 anos</span>
              </div>
            </div>
            <div class="player-info">
              <div><span>Clube</span><strong>Sesi Bauru</strong></div>
              <div><span>Valor</span><strong>R$ 220 mil</strong></div>
              <div><span>Contrato</span><strong>2025</strong></div>
            </div>
            <div class="player-actions">
              <button class="btn-outline" onclick="showToast('Interesse declarado em Marcos Ribeiro!')">Declarar Interesse</button>
              <button class="btn-primary btn-sm">Pitch</button>
            </div>
          </div>
        </div>
      </section>

      <!-- ==================== MEUS JOGADORES ==================== -->
      <section id="jogadores" class="section">
        <h1>Meus Jogadores</h1>
        <p class="subtitle">Elenco atual do seu clube</p>

        <div class="players-grid">
          <div class="player-card own">
            <div class="player-header">
              <div class="player-avatar lg">RF</div>
              <div>
                <h3>Rafael Fontes</h3>
                <span>Levantador • 28 anos</span>
              </div>
            </div>
            <div class="player-info">
              <div><span>Altura</span><strong>1,92 m</strong></div>
              <div><span>Salário</span><strong>R$ 12 mil</strong></div>
              <div><span>Contrato</span><strong>2026</strong></div>
            </div>
            <div class="player-actions">
              <button class="btn-outline" onclick="showToast('Jogador colocado como disponível!')">Disponibilizar</button>
              <button class="btn-primary btn-sm">Editar</button>
            </div>
          </div>
        </div>
      </section>

      <!-- ==================== PITCH ==================== -->
      <section id="pitch" class="section">
        <h1>Enviar Pitch</h1>
        <p class="subtitle">Ofereça um jogador a um clube</p>

        <div class="card form-card">
          <form id="form-pitch" onsubmit="event.preventDefault(); showToast('Pitch enviado com sucesso!');">
            <div class="form-row">
              <div class="form-group">
                <label>Jogador</label>
                <select name="jogador_id" required>
                  <option value="">Selecione o jogador</option>
                  <option value="1">Rafael Fontes</option>
                  <option value="2">Camila Mendes</option>
                </select>
              </div>
              <div class="form-group">
                <label>Clube de destino</label>
                <select name="clube_destino" required>
                  <option value="">Selecione o clube</option>
                  <option value="10">Praia Clube</option>
                  <option value="11">Sesi Bauru</option>
                </select>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Tipo de negócio</label>
                <select name="tipo_negocio" required>
                  <option value="transferencia">Transferência</option>
                  <option value="emprestimo">Empréstimo</option>
                </select>
              </div>
              <div class="form-group">
                <label>Valor proposto (R$)</label>
                <input type="number" name="valor_proposto" placeholder="Ex: 180000" required>
              </div>
            </div>

            <div class="form-group">
              <label>Mensagem / Observações</label>
              <textarea name="mensagem" rows="4" placeholder="Descreva o perfil do jogador, disponibilidade, etc..."></textarea>
            </div>

            <div class="form-actions">
              <button type="button" class="btn-outline">Cancelar</button>
              <button type="submit" class="btn-primary">
                <i class="fas fa-paper-plane"></i> Enviar Pitch
              </button>
            </div>
          </form>
        </div>
      </section>

      <!-- ==================== REQUISITOS ==================== -->
      <section id="requisitos" class="section">
        <h1>Publicar Requisito</h1>
        <p class="subtitle">Informe o que o seu clube está buscando</p>

        <div class="card form-card">
          <form id="form-requisito" onsubmit="event.preventDefault(); showToast('Requisito publicado com sucesso!');">
            <div class="form-row">
              <div class="form-group">
                <label>Posição</label>
                <select name="posicao" required>
                  <option value="">Selecione</option>
                  <option value="LEV">Levantador(a)</option>
                  <option value="PNT">Ponteiro(a)</option>
                </select>
              </div>
              <div class="form-group">
                <label>Idade máxima</label>
                <input type="number" name="idade_max" placeholder="Ex: 28">
              </div>
            </div>

            <div class="form-actions">
              <button type="button" class="btn-outline">Cancelar</button>
              <button type="submit" class="btn-primary">
                <i class="fas fa-bullhorn"></i> Publicar Requisito
              </button>
            </div>
          </form>
        </div>
      </section>

      <!-- ==================== MENSAGENS ==================== -->
      <section id="mensagens" class="section">
        <h1>Mensagens</h1>
        <p class="subtitle">Conversas com outros clubes e agentes</p>
        <div class="card">
          <p style="color: var(--light-gray); text-align: center; padding: 40px 0;">
            <i class="fas fa-comments" style="font-size: 32px; margin-bottom: 12px; display: block;"></i>
            Nenhuma mensagem no momento.
          </p>
        </div>
      </section>

    </main>
  </div>

  <script>
    // ==================== NAVEGAÇÃO ====================
    document.querySelectorAll('.nav-item').forEach(item => {
      item.addEventListener('click', function(e) {
        e.preventDefault();
        const section = this.dataset.section;

        document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
        this.classList.add('active');

        document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
        document.getElementById(section).classList.add('active');
      });
    });

    // ==================== TOAST ====================
    function showToast(msg) {
      const toast = document.getElementById('toast');
      document.getElementById('toast-msg').textContent = msg;
      toast.classList.add('show');
      setTimeout(() => toast.classList.remove('show'), 3200);
    }

    // ==================== NOTIFICAÇÕES ====================
    const notificacoes = [
      { id: 1, jogador: "Camila Mendes", msg: "Estou feliz por jogar no seu time! 🏐❤️", tempo: "2h atrás", lida: false },
      { id: 2, jogador: "Thiago Nunes", msg: "To mó duro de dinheiro... me dá um adiantamento? 💸", tempo: "5h atrás", lida: false },
      { id: 3, jogador: "Larissa Souza", msg: "Treinador, posso melhorar no saque? Quero treinar extra!", tempo: "1 dia atrás", lida: false },
      { id: 4, jogador: "Gabriel Borges", msg: "Obrigado pela confiança! Vamos buscar o título esse ano 💪", tempo: "2 dias atrás", lida: false }
    ];

    function renderNotificacoes() {
      const lista = document.getElementById('notif-list');
      const badge = document.getElementById('notif-badge');
      const naoLidas = notificacoes.filter(n => !n.lida).length;

      badge.textContent = naoLidas;
      badge.style.display = naoLidas > 0 ? 'flex' : 'none';

      lista.innerHTML = notificacoes.map(n => `
        <div class="notif-item ${n.lida ? 'lida' : ''}" onclick="abrirNotificacao(${n.id})">
          <div class="notif-avatar">${n.jogador.split(' ').map(p => p[0]).join('').substring(0,2)}</div>
          <div class="notif-content">
            <strong>${n.jogador}</strong>
            <p>${n.msg}</p>
            <small>${n.tempo}</small>
          </div>
        </div>
      `).join('');
    }

    function toggleNotificacoes() {
      document.getElementById('notif-dropdown').classList.toggle('hidden');
    }

    function abrirNotificacao(id) {
      const notif = notificacoes.find(n => n.id === id);
      if (notif) {
        notif.lida = true;
        showToast(`${notif.jogador}: "${notif.msg}"`);
        renderNotificacoes();
      }
    }

    function marcarTodasLidas() {
      notificacoes.forEach(n => n.lida = true);
      renderNotificacoes();
      showToast('Todas as notificações foram marcadas como lidas');
    }

    document.addEventListener('click', function(e) {
      const wrapper = document.querySelector('.notification-wrapper');
      if (wrapper && !wrapper.contains(e.target)) {
        document.getElementById('notif-dropdown').classList.add('hidden');
      }
    });

    renderNotificacoes();
  </script>
</body>
</html>