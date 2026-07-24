let idRifaAtual = null;
let numerosOcupados = [];
let meusSelecionados = [];
let usuarioLogado = null;

// Verifica login obrigatório
function checarAutenticacao() {
    const localData = localStorage.getItem('usuario_logado');
    if (!localData) {
        window.location.href = 'login.html';
        return;
    }
    usuarioLogado = JSON.parse(localData);
    document.getElementById('user-logged').innerText = `Olá, ${usuarioLogado.nome} (${usuarioLogado.tipo.toUpperCase()})`;
    
    // Se for o admin gabriel, exibe o painel administrativo
    if (usuarioLogado.tipo === 'admin') {
        document.getElementById('painel-admin').classList.remove('hidden');
    }
}

async function carregarDadosBanco() {
    try {
        const resposta = await fetch('api.php?acao=buscar_status');
        const dados = await resposta.json();
        
        if (dados.rifa) {
            idRifaAtual = dados.rifa.id_rifa;
            if (dados.rifa.numero_sorteado !== null) {
                document.getElementById('nome-premio-atual').innerText = dados.rifa.nome_premio + " (Finalizado)";
            } else {
                document.getElementById('nome-premio-atual').innerText = dados.rifa.nome_premio;
            }
            numerosOcupados = dados.numeros_comprados;
        } else {
            document.getElementById('nome-premio-atual').innerText = "Nenhuma rifa ativa.";
            numerosOcupados = [];
            idRifaAtual = null;
        }
        inicializarGrid();
    } catch (e) {
        console.error("Erro ao conectar no servidor PHP", e);
    }
}

function inicializarGrid() {
    const grid = document.getElementById('grid-rifa');
    grid.innerHTML = '';

    for (let i = 1; i <= 1000; i++) {
        const btn = document.createElement('button');
        btn.innerText = String(i).padStart(3, '0');
        
        // Classes base modernas para os botões do grid
        btn.className = "rounded-md py-2 text-xs font-semibold transition-all duration-150 tabular-nums ";

        if (numerosOcupados.includes(i)) {
            btn.className += "bg-red-950/40 border border-red-900/50 text-red-400/30 cursor-not-allowed";
            btn.disabled = true;
        } else {
            if (meusSelecionados.includes(i)) {
                btn.className += "bg-gradient-to-br from-purple-500 to-violet-700 border border-purple-400 text-white font-bold shadow-lg shadow-purple-500/30";
            } else {
                btn.className += "bg-[#242432] border border-[#2a2a3a] text-slate-300 hover:border-purple-400";
            }
            btn.onclick = () => selecionarNumero(i, btn);
        }
        grid.appendChild(btn);
    }
}

function selecionarNumero(num, elemento) {
    if (meusSelecionados.includes(num)) {
        meusSelecionados = meusSelecionados.filter(n => n !== num);
        elemento.className = "rounded-md py-2 text-xs font-semibold transition-all duration-150 tabular-nums bg-[#242432] border border-[#2a2a3a] text-slate-300 hover:border-purple-400";
    } else {
        meusSelecionados.push(num);
        elemento.className = "rounded-md py-2 text-xs font-semibold transition-all duration-150 tabular-nums bg-gradient-to-br from-purple-500 to-violet-700 border border-purple-400 text-white font-bold shadow-lg shadow-purple-500/30";
    }
    document.getElementById('numeros-escolhidos').innerText = meusSelecionados.map(n => String(n).padStart(3, '0')).join(', ') || '-';
}

async function confirmarCompra() {
    if (!idRifaAtual) return alert("Não há nenhuma rifa ativa no momento.");
    if (meusSelecionados.length === 0) return alert("Escolha ao menos 1 número.");

    const resposta = await fetch('api.php?acao=comprar', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            id_rifa: idRifaAtual, 
            id_usuario: usuarioLogado.id_usuario,
            numeros: meusSelecionados 
        })
    });

    const resultado = await resposta.json();
    alert(resultado.mensagem);
    
    if (resultado.sucesso) {
        meusSelecionados = [];
        document.getElementById('numeros-escolhidos').innerText = '-';
        carregarDadosBanco();
    }
}

async function cadastrarPremio() {
    const nomePremio = document.getElementById('premio-nome').value;
    if (!nomePremio) return alert("Informe o prêmio!");

    const resposta = await fetch('api.php?acao=criar_rifa', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nome_premio: nomePremio })
    });
    
    const resultado = await resposta.json();
    alert(resultado.mensagem);

    document.getElementById('premio-nome').value = '';
    document.getElementById('box-resultado-ganhador').classList.add('hidden');
    document.getElementById('resultado-sorteio').innerHTML = '';
    carregarDadosBanco();
}

async function realizarSorteio() {
    if (!idRifaAtual) return alert("Nenhuma rifa ativa.");
    
    const resposta = await fetch('api.php?acao=sortear', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_rifa: idRifaAtual })
    });

    const resultado = await resposta.json();
    if (resultado.sucesso) {
        const boxResultado = document.getElementById('box-resultado-ganhador');
        const containerInfo = document.getElementById('resultado-sorteio');
        
        boxResultado.classList.remove('hidden');
        
        // Renderização moderna contendo o número sorteado, o nome do sortudo e quantas cotas ele comprou no total
        containerInfo.innerHTML = `
            <div class="mx-auto mt-2 inline-block rounded-2xl border border-violet-400/40 bg-gradient-to-br from-violet-600/20 to-fuchsia-600/10 px-8 py-4 shadow-xl">
                <p class="text-[10px] font-bold uppercase tracking-widest text-violet-300">Número Sorteado</p>
                <p class="mt-1 text-6xl font-black tabular-nums tracking-tight text-white">${String(resultado.vencedor).padStart(3, '0')}</p>
            </div>
            
            <div class="mx-auto mt-6 grid max-w-md gap-3 grid-cols-2 text-left">
                <div class="rounded-xl border border-[#2a2a3a] bg-black/40 p-3">
                    <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">🏆 Ganhador</p>
                    <p class="mt-0.5 text-base font-bold text-slate-200">${resultado.nome_ganhador}</p>
                </div>
                <div class="rounded-xl border border-[#2a2a3a] bg-black/40 p-3">
                    <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-500">🎟️ Total de Cotas</p>
                    <p class="mt-0.5 text-base font-bold text-purple-400">${resultado.total_cotas} número(s)</p>
                </div>
            </div>
            <p class="mt-4 text-xl animate-bounce">🎉 🥳</p>
        `;
        
        carregarDadosBanco();
    } else {
        alert(resultado.mensagem);
    }
}

function deslogar() {
    localStorage.removeItem('usuario_logado');
    window.location.href = 'login.html';
}

window.onload = () => {
    checarAutenticacao();
    carregarDadosBanco();
};