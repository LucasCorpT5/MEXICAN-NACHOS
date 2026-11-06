	function getUrlParams() {
		const params = new URLSearchParams(window.location.search);
		let paramsObject = {};
		params.forEach((value, key) => {
			paramsObject[key] = value;
		});
		return paramsObject;
	}

	function appendParamsToLinks() {
		const params = getUrlParams();
		const links = document.querySelectorAll('a');

		links.forEach(link => {
			try {
				const url = new URL(link.href);
				if (url.protocol !== 'http:' && url.protocol !== 'https:' && url.protocol !== 'file:') return;
				Object.keys(params).forEach(key => {
					url.searchParams.set(key, params[key]);
				});
				link.href = url.toString();
			} catch(e) { /* skip invalid URLs */ }
		});
	}

	function redirectWithParams(baseUrl) {
		const params = getUrlParams();
		const url = new URL(baseUrl, window.location);

		Object.keys(params).forEach(key => {
			url.searchParams.set(key, params[key]);
		});

		window.location.href = url.toString();
	}

	window.addEventListener('load', appendParamsToLinks);

/*
mimikyu careca q mandou
▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒██████████▀▀▒▒▒▒▒▒▒▒▒▀▀▀▓▓▓▓▓▓▓▓▓▓██████▓▓▓@▄▄
░░▒▒▒▒▒▒▒▒▒▒▒▒▒░▒░░░▒▒▒▒▒▒▒▄▓▓████▓███████████████▓▓▓p▒▒▒▒▒░▒░░░▒▒▒▀▀▒"▀åH▌$Hß▓▓
░░░░░▒▒▒▒▒▒▒▒▒▒░░▒▒▒▒▒▒▄▓███████████████████████████████@▒▒░░░░░░░░░░░▒▒▒▒▒▒▒▒░▒
░░░░░░░░░░░░░░░░░░░░▒▓████████████████████████████████████▄▒░░░░░░░░░░░░░░░░░░░░
░░░░░░░░░░░░░░░░░░▒╓███████████████████████████████████████▓▒░░░░░░░░░░░░░░░░░░░
░░░░░░░░░░░░░░░░░░╫▓▓█████████▓▓▓▓▓▓▓▓▓▓▓███████████████████▓▓▒░░░░░░░░░░░░░░░░
░░░░░░░░░░░░░░░░░╫▓▓████████▌▓╣╢╣╫╣Ñ▒▒▒▒╣╫╣╢╣╫╣╢▓▓████████████▓▒▒░░░░░░░░░░░░░░░
░░░░░░░░░░░░░░░▒▒▓▓██████▓▓╣▒▒▒╢▒▒▒▒▒▒▒▒▒▒▒▒▒╫╢╢▓▓▓▓▓█████████▌▒▒░░░░░░░░░░░░░░░
░░░░░░░░░░░░░░░▒▄▓██▒██▓▓▒▒▒▒╟╣╢▒▒▒▒▒▒▒▒▒▒▒▒▒▒╫╫▓▓▓▓▓▓▓▓████████▌░░░░░░░░░░░░░░░
░░░░░░░░░░░░░░▒▒███░▐█╢▒▒▒╢╫╣╢╢╣▒▒▒▒▒▒░▒▒▒▒▒▒▒╢╢╣╣╢╣▓▓▓▓▓▓████▀██░░░░░░░░░░░░░░░
▒▒▒▒▒▒▒▒▒░░░░░▒▒▓█▒▒▓▓╣▒╣╫╣╢╣╫╣╣▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒╫╣╫╣╢╣╫▓▓▓▓███▌▒▒▒░░░░░░░░░░░░░░░
▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒███▄█▓▓▓╣╫╣╢╣▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒╣╫╣▓▓▓▓▓▓▓███▌▒▒▒▒▒▒▒▒░░░░░░░░░░
▒▒▒▒▒▒▒▒▒▒▒▒▒╬▓▓█████▓▓▓╣╣▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒╢╫╣▓▓▓▓▓███████▓▓╢▒▒▒▒▒▒▒▒▒▒▒▒
▒▒▒▒▒▒▒▒▒▒▒▒▓▓▓█▓▓▓▓█▓▓╣╣▓▓▓▓@╣g▒▒▒▒▒▒▒▒▒▒▒▒▒▒╢╣▓▓▓▓▓▓▓▓▓▓██▓▓▓▓█▓██▌▒▒▒▒▒▒▒▒▒▒▒
▒▒▒▒▒▒▒▒▒▒▒╫▌▓██▓▓▓▓▓▓▓▓▓▓▓▓▓▓███▓▓▓╣╬▒▒╣╫▓▓█████▓▓▓▓▓███▓██▓▓▓▓█▓▓▓█▒▒▒▒▒▒▒▒▒▒▒
▒▒▒▒▒▒▒▒▒▒▒▐▓███▓▓▓▓▓╫▓╫▓▓▓▓▓▓▓▓████▓▓▒▒▒▓▓███▓▓▓▓▓▓▓▓███▓▓█▓▓▓▓██▓▓█▒▒▒▒▒▒▒▒▒▒▒
▒▒▒▒▒▒▒▒▒▒▒▒█████████╫▓▓██▓▓▓▓▓▓▓▓▓▓╣╣▒▒▒╫▓▓▓▓▓▓▓▓▓▓███▓▓▓▓█▓▓▓▓█████▒▒▒▒▒▒▒▒▒▒▒
▒▒▒▒▒▒▒▒▒▒▒▒█████████▓╣╢╣▓██████╣╣╢╢╣▒▒░▒░╢╢▓╫╢▓▓████▓╣╢▓▓▓██████████▒▒▒▒▒▒▒▒▒▒▒
▓▓▓▓▓▓▓▓▓▓▓▓▓████████╫▓╢╣▒▒║▒Ñ▒▒╢╫╣╢▒▒▒▒░▒▒╫╣╫╣╢▒▒▒╢╣╫╣╫▓▓▓██████████▓▓▓▓▓▓▓▓╬╬╬
█████████████████████▓▓╢▒▒▒▒▒▒▒╠╣╫▒╢▒▒▒▒▒▒▒╫╣╫▓▓@▒▒▒D║╣▓▓▓██████████████████████
█████████████████████▓▓▓╣╬@@@╬╣╫▓@╣▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓███████████████████████
█████████████████████████▓▓▓▓╣╢╢╣▓█████████████▓▓▓▓▓████████████████████████████
████████████████████████████▓▓▓▓╣╫▓▓▌▓▓▓██▓▓▓▓▓▓▓▓▓▓███████████████▓▓███████████
███████████████████████▓▌▓▓▓███▓▓▓▓▓▓▓▓▒▒▒▓▓▓▓▓▓████▓██████████████▓▓╢▓█████████
███████████████████████████▓▓▓▓▓▓▓▓▓▀▀▀▀▀▀▀▀▓▓▓▓█▓▓▓█████████████▓█▓▓▓▓▓████████
███████████████████▓▓████████▓▓▓▓▓▓▓@▒▒p▒▒▒║╣▓▓╣▓▓▓██████████████████▓▓╫╣▓██████
███████████████▓▓▓▓▓▓▓█████████▓▓▓▓███████████▓▓▓▓███████████████████▓▓╫▓╫╣╢▒▀▓▓
▌▓▓▓███████▓▓▓▓▓▓▓▓▓▓▓▓█████████▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓██████████████████████▓▓▌▓▓▓@D▒▒
▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓████████▓▓▓▓▓╣╣╣╫╣▓▓▓▓███████████████████████▓╟▓▓▓╫╣╬╣╢
▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓██████████▓▓▓▓▓▓▓████████████████▌▓▓███████▓▓▓▓▓▓▓▓╣╢
▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓█████████████████████████████▓▓██▓▓▓█▓▓▓█▓▓▓▓▓▓▓▓▓@
▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓█▓▓▓▓▓▓▓▓▓▓▓▓█████████████████████████▌▓██▓▓▓██▓▓▓▓▓█▓▓▓▓▓▓▓▓▓
▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓████████████████████████▓▓▓▓██▓▓▓▓▓▓▓▓█▓▓▓▓▓▓▓▓
▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓██▓██████████████████▓▓▓▌▓███▓▓▓▓▓▓▓▓▓▓▓█▓▓▓▓▓▓▓
▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓█▓▓███████████████╫▓█▓▓██▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓
▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓███████████▌▓▓▓▓█▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓█▓▓▓▓▓


19 Julga-o também da maneira seguinte, segundo os teus critérios. Ordena à tua alma que esteja na Índia e eis que, mais rápida que tua ordem lá estará, não por ter viajado de um local e outro, mas como se já estivesse lá. Ordena que voe para o céu, e não necessitará a mesma de asas: nada pode impedí-la, nem o fogo do sol, nem o éter, nem a revolução do céu, nem os corpos dos outros astros: mas, cortando todos os espaços, subirá em seu vôo até ao último dos corpos.
E se quiseres passar a abóbada do universo e contemplar o que existe além dela (se é que algo existe depois dela): tu o podes.
20 Vês que potência, que velocidade possuis! E se podes tudo isto, Deus não o poderia? É desta maneira então que deves conceber Deus: tudo que é contido nele como pensamentos, o mundo, ele mesmo, o Todo. Se não te fazes igual a Deus, não podes compreender a Deus: pois o semelhante só é inteligível ao semelhante. Faça-te crescer até corresponder à grandeza sem medida, por um salto que te libere de todo corpo; eleva-te acima de todo tempo, torna-te o Aíòn: então compreenderás Deus. Sabendo que não é impossível para ti, estima-o imortal e capaz de tudo compreender, toda arte, toda ciência, o caráter de todo ser vivente. Sobe acima de toda altura, desce mais que toda profundidade, reúna em ti as sensações de todo o criado, do fogo e da água, do seco e do úmido, imaginando que estás ao mesmo tempo na terra, no mar, no céu e que ainda não nasceste e que estás no ventre materno, que és adolescente, ancião, que estás morto e que estás além da morte. Se alcanças com o pensamento essas coisas ao mesmo tempo: tempo, lugar, substância, qualidade, quantidade, podes compreender Deus.
21 Mas se mantens tua alma aprisionada no corpo, se a abaixas e dizes: “Eu não concebo nada, eu não posso, tenho medo do mar, não posso subir ao céu; não sei o que sou, não sei o que serei” que queres com Deus? Pois não podes alcançar com o pensamento nenhuma das coisas belas e boas, tanto amas teu corpo e és malvado. O vício supremo, indubitavelmente, é não conhecer o divino. Contrariamente, ser capaz de conhecer, e ter tido a vontade e a firme esperança, é a via direta que conduz ao Bem e uma via fácil. Durante tua marcha, ele virá em toda parte e teu encontro, em todo lugar se oferecerá à tua vista, mesmo no lugar e na hora em que não o esperas, estejas em vigília ou em repouso, navegues ou caminhes, de noite ou de dia, falando ou calando-te: pois nada existe que ele não seja.
22 Dirás agora: “Deus é invisível?” Não fala assim, o que é mais manifesto que Deus? Ele criou tudo para que o vejas através de todos os seres. Eis o bem de Deus, o poder miraculoso de Deus de se manifestar através de todos os seres. Pois nada há de invisível mesmo entre os incorpóreos. O intelecto se torna visível no ato de pensar, Deus no ato de criar.

Minhas revelações cessam neste ponto, ó Trismegistos. Para o resto siga o mesmo método e não serás decepcionado.
*/