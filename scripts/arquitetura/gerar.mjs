// Gera docs/arquitetura/atlas-tecnocel.html a partir do codigo que esta no indice do Git.
// Uso: node scripts/arquitetura/gerar.mjs            grava o atlas
//      node scripts/arquitetura/gerar.mjs --conferir  so confere; sai com erro se o atlas estiver velho
import { execFileSync } from 'node:child_process';
import { readFileSync, writeFileSync } from 'node:fs';

const MODELO = 'scripts/arquitetura/modelo.html';
const SAIDA = 'docs/arquitetura/atlas-tecnocel.html';
const PASTAS = ['app', 'routes', 'bootstrap', 'database/migrations', 'docker'];

process.chdir(execFileSync('git', ['rev-parse', '--show-toplevel'], { encoding: 'utf8' }).trim());

// Caminho da requisicao: quem responde, titulo, explicacao e arquivo que comprova. Mudou o caminho, muda aqui.
const PASSOS = [
  ['servidor', 'Nginx', 'Recebe o pedido do navegador e repassa ao PHP.', 'docker/nginx/default.conf.template'],
  ['app', 'Rota', 'O endereço pedido é reconhecido e define as conferências que vêm a seguir.', 'routes/service_orders.php'],
  ['app', 'Sessão', 'Lê da sessão, no servidor, qual é a loja. Ela nunca vem do endereço.', 'app/Support/Tenancy/SetStoreContext.php'],
  ['app', 'Loja atual', 'Abre a transação e avisa ao banco qual é a loja (set_config). É o equivalente do withTenant.', 'app/Support/Tenancy/StoreContext.php'],
  ['app', 'Usuário e MFA', 'Carrega quem está pedindo e cobra o segundo fator de quem tem permissão administrativa.', 'app/Http/Middleware/EnsureMfaForAdmins.php'],
  ['app', 'Permissões', 'Nega por padrão. Só passa quem tem a permissão certa.', 'app/Domain/Identity/Providers/AuthorizationServiceProvider.php'],
  ['app', 'Tela', 'Exemplo: a tela da ordem de serviço recebe o diagnóstico e chama a ação.', 'app/Livewire/ServiceOrders/Show.php'],
  ['app', 'Ação', 'Exemplo: registrar o diagnóstico. Confere a permissão de novo e grava.', 'app/Domain/ServiceOrders/Actions/RecordDiagnosis.php'],
  ['app', 'Filtro da loja', 'Toda consulta dos modelos leva a loja junto. Sem loja, dá erro.', 'app/Support/Tenancy/StoreScope.php'],
  ['banco', 'RLS', 'O banco confere linha por linha e só libera as da loja atual.', 'database/migrations/2026_11_15_100100_create_service_orders_table.php'],
  ['banco', 'Tabelas da loja', 'Os dados saem ou são gravados. As chaves impedem ligar registros de lojas diferentes.', 'database/migrations/2026_11_14_130000_create_customers_table.php'],
];

const DOMINIOS = {
  ServiceOrders: 'Ordens de serviço', Finance: 'Financeiro', Identity: 'Usuários e papéis', WhatsApp: 'WhatsApp',
  Quotes: 'Orçamentos', Stores: 'Lojas', Stock: 'Estoque', Warranty: 'Garantia', SupportMode: 'Suporte',
  Settings: 'Configurações', Reports: 'Relatórios', Devices: 'Aparelhos', Credit: 'Fiado', Licensing: 'Mensalidade',
  Customers: 'Clientes', Communication: 'Mensagens', Audit: 'Auditoria e retenção', AuditTrail: 'Auditoria e retenção',
  Retention: 'Auditoria e retenção',
};
const ORDEM = [
  'Rotas e servidor', 'Portas de entrada', 'Isolamento da loja', 'Usuários e papéis', 'Telas (Livewire)', 'Controladores',
  'Ordens de serviço', 'Orçamentos', 'Garantia', 'Aparelhos', 'Clientes', 'Financeiro', 'Fiado', 'Estoque', 'Relatórios',
  'WhatsApp', 'Mensagens', 'Lojas', 'Mensalidade', 'Suporte', 'Configurações', 'Auditoria e retenção',
];
const FINAL = ['Comandos', 'Apoio', 'Banco (PostgreSQL)'];

/** Modulo e grupo de cor. Dominio novo sem nome em DOMINIOS aparece com o nome da propria pasta. */
function modulo(arquivo) {
  const p = arquivo.split('/');
  if (p[0] === 'database' || arquivo.startsWith('docker/db')) return ['Banco (PostgreSQL)', 'ban'];
  if (p[0] !== 'app') return ['Rotas e servidor', 'ent'];
  if (p[1] === 'Domain') return [DOMINIOS[p[2]] ?? p[2], 'dom'];
  if (p[1] === 'Livewire') return ['Telas (Livewire)', 'ent'];
  if (p[1] === 'Http') return p[2] === 'Controllers' ? ['Controladores', 'ent'] : ['Portas de entrada', 'seg'];
  if (p[1] === 'Support' && p[2] === 'Tenancy') return ['Isolamento da loja', 'seg'];
  return p[1] === 'Console' ? ['Comandos', 'apo'] : ['Apoio', 'apo'];
}

/** Conteudo do indice do Git: e exatamente o que vai para o commit, sem mudanca solta da pasta. */
function lerIndice() {
  const lista = execFileSync('git', ['ls-files', '-s', '-z', ...PASTAS], { maxBuffer: 1e8, encoding: 'utf8' })
    .split('\0').filter(Boolean).map((l) => /^\d+ (\w+) \d+\t(.+)$/s.exec(l)).filter((m) => m && /\.(php|conf|conf\.template|sh)$/.test(m[2]));
  const saida = execFileSync('git', ['cat-file', '--batch'], { input: lista.map((m) => m[1]).join('\n') + '\n', maxBuffer: 5e8 });
  let pos = 0;
  return lista.map((m) => {
    const fim = saida.indexOf(10, pos);
    const tamanho = Number(saida.toString('utf8', pos, fim).split(' ')[2]);
    const texto = saida.toString('utf8', fim + 1, fim + 1 + tamanho).replace(/\r\n/g, '\n');
    pos = fim + 2 + tamanho;
    return { f: m[2], texto };
  });
}

/** Ligacoes reais: `use`, nome completo App\\... e classe do mesmo namespace. */
function ligacoes(arquivos) {
  const classes = new Map();
  arquivos.forEach((x, i) => {
    x.ns = /^namespace\s+([\w\\]+);/m.exec(x.texto)?.[1];
    const nome = /^(?:abstract |final |readonly )*(?:class|interface|trait|enum)\s+(\w+)/m.exec(x.texto)?.[1];
    if (x.ns && nome) classes.set(x.ns + '\\' + nome, i);
  });
  const achadas = new Set();
  arquivos.forEach((x, i) => {
    if (!x.f.endsWith('.php')) return;
    const fonte = x.texto.replace(/\/\*[\s\S]*?\*\//g, ' ').replace(/(^|\s)\/\/.*$/gm, ' ');
    const juntar = (nome) => {
      const j = classes.get(nome.replace(/^\\/, ''));
      if (j !== undefined && j !== i) achadas.add(i + ',' + j);
    };
    for (const u of fonte.matchAll(/^use\s+([\w\\]+)(?:\s+as\s+\w+)?;/gm)) juntar(u[1]);
    for (const u of fonte.matchAll(/\\?App\\[\w\\]+/g)) juntar(u[0]);
    if (!x.ns) return;
    const semTexto = fonte.replace(/'(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*"/g, "''");
    const importadas = new Set([...fonte.matchAll(/^use\s+[\w\\]*?(\w+);/gm)].map((m) => m[1]));
    for (const u of semTexto.matchAll(/(?<![\w\\$>])([A-Z]\w+)/g)) if (!importadas.has(u[1])) juntar(x.ns + '\\' + u[1]);
  });
  return [...achadas].map((e) => e.split(',').map(Number));
}

function montar() {
  const arquivos = lerIndice();
  const grupos = new Map(arquivos.map((x) => modulo(x.f)));
  const novos = [...grupos.keys()].filter((n) => !ORDEM.includes(n) && !FINAL.includes(n)).sort();
  const nomes = [...ORDEM, ...novos, ...FINAL].filter((n) => grupos.has(n));
  arquivos.forEach((x) => { x.m = nomes.indexOf(modulo(x.f)[0]); });
  arquivos.sort((a, b) => a.m - b.m || (a.f < b.f ? -1 : 1));
  const passos = PASSOS.map(([q, t, d, f]) => {
    const i = arquivos.findIndex((x) => x.f === f);
    if (i < 0) throw new Error(`Atlas: o passo "${t}" aponta para ${f}, que não existe mais. Ajuste PASSOS em scripts/arquitetura/gerar.mjs.`);
    return { q, t, d, i };
  });
  const dados = {
    mods: nomes.map((n) => ({ n, g: grupos.get(n) })),
    files: arquivos.map((x) => [x.f, x.m, x.texto.split('\n').length]),
    links: ligacoes(arquivos),
    passos,
  };
  const modelo = readFileSync(MODELO, 'utf8').replace(/\r\n/g, '\n');
  return { dados, html: modelo.replace('/*DADOS*/null', () => JSON.stringify(dados).replace(/</g, '\\u003c')) };
}

try {
  const { dados, html } = montar();
  const resumo = `${dados.files.length} arquivos, ${dados.links.length} ligações`;
  if (process.argv.includes('--conferir')) {
    let atual = '';
    try { atual = readFileSync(SAIDA, 'utf8').replace(/\r\n/g, '\n'); } catch { /* sem atlas: cai no erro abaixo */ }
    if (atual !== html) throw new Error('Atlas desatualizado. Rode: node scripts/arquitetura/gerar.mjs');
    console.log(`Atlas em dia: ${resumo}.`);
  } else {
    writeFileSync(SAIDA, html);
    console.log(`Atlas gerado: ${resumo}.`);
  }
} catch (erro) {
  console.error(erro.message);
  process.exit(1);
}
