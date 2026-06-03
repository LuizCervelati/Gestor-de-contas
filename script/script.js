document.addEventListener("DOMContentLoaded", function() {
    // MENU E SUBMENU: ABRIR E FECHAR QUANDO CLICADO
    var submenus = document.querySelectorAll(".submenu > a");
    submenus.forEach(function(submenu) {
        submenu.addEventListener("click", function(event) {
            event.preventDefault();
            var submenuParent = this.parentElement;
            var submenuChildren = submenuParent.querySelector(".submenu-contas");
            if (submenuChildren) {
                submenuChildren.classList.toggle("visible"); // Alternar a classe para mostrar/esconder o submenu
            }
        });
    });

    var submenu2 = document.querySelectorAll(".submenu-2 > a");
    submenu2.forEach(function(submenu) {
        submenu.addEventListener("click", function(event) {
            event.preventDefault();
            var submenuParent = this.parentElement;
            var submenuChildren = submenuParent.querySelector(".submenu-3");
            if (submenuChildren) {
                submenuChildren.classList.toggle("visible"); // Alternar a classe para mostrar/esconder o submenu
            }
        });
    });
    
});

// Todas as contas
// Define o setor selecionado no campo oculto
function setDestino(dest) {
    document.getElementById('destino').value = dest;
}
/* 
Valida o envio do formulário:
- Verifica se um setor foi escolhido
- Verifica se pelo menos uma conta foi marcada
- Adiciona inputs ocultos com os valores dos checkboxes selecionados
*/
function confirmarEnvio() {
    const destino = document.getElementById('destino').value;
    if (!destino) {
        alert('Selecione um setor!');
        return false;
    }

    const selecionados = Array.from(document.querySelectorAll("input[name='selected_items[]']:checked"));
    if (selecionados.length === 0) {
        alert('Selecione pelo menos uma conta!');
        return false;
    }

    const container = document.getElementById('selected-hidden-inputs');
    container.innerHTML = ''; // Limpa antes

    // Cria um input hidden para cada conta marcada
    selecionados.forEach(item => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'selected_items[]';
        input.value = item.value;
        container.appendChild(input);
    });

    return true;
}
// Todas as contas
// Script para destacar a linha da tabela quando o checkbox for marcado
document.addEventListener("DOMContentLoaded", function() {
    const checkboxes = document.querySelectorAll("input[type='checkbox']");
    
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener("change", function() {
            const row = this.closest("tr");
            if (this.checked) {
                row.classList.add("highlight"); // Adiciona classe de destaque
            } else {
                row.classList.remove("highlight"); // Remove classe se desmarcado
            }
        });
    });
});




    // Função para atualizar os dados do gráfico
    function updateChartData() {
        // Obter novos dados reais
        $.ajax({
            url: 'get_chart_data.php', // Substitua pelo endpoint real
            method: 'GET',
            success: function(response) {
                var newData = response.data; // Supondo que a resposta contenha os dados necessários
                // Verifique o formato da resposta antes de atualizar o gráfico
                if (Array.isArray(newData)) {
                    // Atualizar os dados no gráfico
                    myChart.data.datasets[0].data = newData;
                    myChart.update();
                } else {
                    console.log('Dados inválidos recebidos:', newData);
                }
            },
            error: function(error) {
                console.log('Erro ao obter novos dados:', error);
            }
        });
    }

    // Atualizar os dados a cada 5 minutos (300000 ms)
    setInterval(updateChartData, 300000);

    // Atualizar os dados imediatamente ao carregar a página
    updateChartData();

// Funções para converter o texto de inputs para maiúsculas ou minúsculas
function converterMaiusculas(input) {
    input.value = input.value.toUpperCase();
}

function converterMinusculas(input) {
    input.value = input.value.toLowerCase();
}

