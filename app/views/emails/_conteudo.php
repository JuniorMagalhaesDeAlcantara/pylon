<?php
/**
 * Conteúdo do e-mail de boas-vindas em um lugar só (o HTML e o texto puro usam a mesma lista).
 * Variáveis: $tipo, $endereco, $download, $instituicao
 */
$resp = $tipo === 'responsavel';
$adm = $tipo === 'admin';

$intro = $resp
    ? "Você foi cadastrado(a) pela $instituicao no Pylon, o sistema de gestão que a creche usa para manter as famílias por perto. Com ele você acompanha, pelo celular, o dia a dia do seu filho ou da sua filha na creche."
    : "Você foi cadastrado(a) pela $instituicao no Pylon, o sistema de gestão da creche. É por ele que você registra o dia a dia da sua turma e conversa com as famílias.";

$recursos = $resp ? [
    ['🚪', 'Chegada e saída', 'Aviso na hora em que a criança entra e sai da creche. O registro é feito na portaria com o seu QR Code.'],
    ['🍽️', 'Rotina do dia', 'Alimentação, sono, humor, hidratação, higiene e atividades, preenchidos pelos professores.'],
    ['🩺', 'Saúde', 'Ocorrências (febre, quedas, mal-estar…) e os medicamentos dados, com dose e horário.'],
    ['📸', 'Mural', 'Fotos, recados da turma e avisos da coordenação.'],
    ['📅', 'Agenda', 'Reuniões, festas, feriados e eventos da creche.'],
    ['🔔', 'Notificações', 'Tudo o que é importante chega no sino do app, e você escolhe quais avisos quer receber.'],
    ['🪪', 'Seu QR Code', 'Fica no app em "Meu QR". Mostre na portaria para deixar ou buscar a criança.'],
] : [
    ['✅', 'Chamada do dia', 'Presença automática pelas entradas e saídas, com ajuste manual quando precisar.'],
    ['🍽️', 'Rotina da turma', 'Alimentação, sono, humor, hidratação, higiene e atividades de cada criança.'],
    ['🩺', 'Saúde', 'Registro de ocorrências e controle dos medicamentos, com aviso automático às famílias.'],
    ['📸', 'Mural', 'Fotos e recados para as famílias da sua turma.'],
    ['📅', 'Agenda', 'Reuniões, festas, feriados e eventos da creche.'],
];

if ($adm) {
    $intro = "Você foi cadastrado(a) como administrador(a) do Pylon, o sistema de gestão da $instituicao.";
    $recursos = [
        ['🗂️', 'Cadastros', 'Turmas, alunos, famílias e os acessos da equipe.'],
        ['🚪', 'Portaria e chamada', 'Entradas e saídas por QR Code e a presença do dia.'],
        ['🩺', 'Saúde', 'Ocorrências, com ciente e impressão, e medicamentos.'],
        ['📸', 'Mural e agenda', 'Recados, avisos e eventos da creche.'],
    ];
}

$privacidade = $resp
    ? 'Você vê somente as informações das crianças ligadas a você. Ninguém de fora tem acesso a elas.'
    : ($adm
        ? 'Seu acesso é total. Não compartilhe a sua senha.'
        : 'Você vê somente as crianças das turmas ligadas a você.');

$passosAndroid = [
    "No celular, abra o Google Chrome e entre na página de download: $download",
    'Toque em "Baixar o app" e espere o download terminar.',
    'Toque no arquivo baixado (aparece no aviso de download ou na pasta Downloads).',
    'Se o celular avisar que não permite instalar apps desta fonte, toque em "Configurações", ative "Permitir desta fonte" e volte.',
    'Toque em "Instalar". Se aparecer um aviso do Play Protect, toque em "Mais detalhes" e depois em "Instalar mesmo assim".',
    'Pronto: o ícone do Pylon aparece junto com os seus outros apps.',
];
$passosAndroidSemApk = [
    "Abra o Google Chrome e entre em $endereco",
    'Toque nos três pontinhos ⋮ no canto superior direito.',
    'Toque em "Instalar app" (em alguns celulares aparece "Adicionar à tela inicial").',
    'Confirme em "Instalar". O ícone do Pylon aparece com os seus outros apps.',
];
$passosIphone = [
    "Abra o Safari (precisa ser o Safari, o navegador da bússola azul) e entre em $endereco",
    'Toque no botão Compartilhar: o quadrado com uma seta para cima, na barra de baixo. Se não aparecer, toque primeiro nos três pontinhos ••• e depois em "Compartilhar".',
    'Role a lista para baixo e toque em "Adicionar à Tela de Início".',
    'Se aparecer a opção "Abrir como App Web", deixe ativada.',
    'Toque em "Adicionar", no canto superior direito.',
    'Pronto: o ícone do Pylon fica na tela do iPhone e abre como um app.',
];
$passosAcesso = [
    'Abra o Pylon (pelo ícone ou pelo endereço) e entre com o seu e-mail e a senha provisória acima.',
    'No primeiro acesso, o Pylon pede que você crie uma senha só sua, com pelo menos 8 caracteres.',
    'Esqueceu a senha? Na tela de entrada, toque em "Esqueci minha senha" e enviamos um link para este e-mail.',
];
