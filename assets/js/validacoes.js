// Validações de formulário
class ValidadorFormulario {
    constructor() {
        this.erros = [];
    }

    validarCNPJ(cnpj) {
        cnpj = cnpj.replace(/[^\d]/g, '');
        
        if (cnpj.length !== 14) {
            return { valido: false, mensagem: 'CNPJ deve ter 14 dígitos' };
        }
        
        // Verifica se todos os dígitos são iguais
        if (/^(\d)\1+$/.test(cnpj)) {
            return { valido: false, mensagem: 'CNPJ inválido' };
        }
        
        // Validação dos dígitos verificadores
        let tamanho = cnpj.length - 2;
        let numeros = cnpj.substring(0, tamanho);
        let digitos = cnpj.substring(tamanho);
        let soma = 0;
        let pos = tamanho - 7;
        
        for (let i = tamanho; i >= 1; i--) {
            soma += numeros.charAt(tamanho - i) * pos--;
            if (pos < 2) pos = 9;
        }
        
        let resultado = soma % 11 < 2 ? 0 : 11 - soma % 11;
        if (resultado != digitos.charAt(0)) {
            return { valido: false, mensagem: 'CNPJ inválido' };
        }
        
        tamanho = tamanho + 1;
        numeros = cnpj.substring(0, tamanho);
        soma = 0;
        pos = tamanho - 7;
        
        for (let i = tamanho; i >= 1; i--) {
            soma += numeros.charAt(tamanho - i) * pos--;
            if (pos < 2) pos = 9;
        }
        
        resultado = soma % 11 < 2 ? 0 : 11 - soma % 11;
        if (resultado != digitos.charAt(1)) {
            return { valido: false, mensagem: 'CNPJ inválido' };
        }
        
        return { valido: true, mensagem: 'CNPJ válido' };
    }

    validarData(data) {
        const regex = /^\d{4}-\d{2}-\d{2}$/;
        if (!regex.test(data)) {
            return { valido: false, mensagem: 'Formato de data inválido. Use YYYY-MM-DD' };
        }
        
        const date = new Date(data);
        if (isNaN(date.getTime())) {
            return { valido: false, mensagem: 'Data inválida' };
        }
        
        return { valido: true, mensagem: 'Data válida' };
    }

    validarEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const valido = regex.test(email);
        
        return {
            valido: valido,
            mensagem: valido ? 'E-mail válido' : 'E-mail inválido'
        };
    }

    validarTelefone(telefone) {
        const limpo = telefone.replace(/\D/g, '');
        const valido = limpo.length >= 10 && limpo.length <= 11;
        
        return {
            valido: valido,
            mensagem: valido ? 'Telefone válido' : 'Telefone deve ter 10 ou 11 dígitos'
        };
    }

    validarValorMonetario(valor) {
        const regex = /^\d{1,3}(\.\d{3})*,\d{2}$/;
        const valido = regex.test(valor) || /^\d+,\d{2}$/.test(valor);
        
        return {
            valido: valido,
            mensagem: valido ? 'Valor válido' : 'Formato inválido. Use 0,00 ou 1.000,00'
        };
    }

    formatarCNPJ(cnpj) {
        cnpj = cnpj.replace(/\D/g, '');
        
        if (cnpj.length === 14) {
            return cnpj.replace(/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/, '$1.$2.$3/$4-$5');
        }
        
        return cnpj;
    }

    formatarCPF(cpf) {
        cpf = cpf.replace(/\D/g, '');
        
        if (cpf.length === 11) {
            return cpf.replace(/^(\d{3})(\d{3})(\d{3})(\d{2})$/, '$1.$2.$3-$4');
        }
        
        return cpf;
    }

    formatarTelefone(telefone) {
        telefone = telefone.replace(/\D/g, '');
        
        if (telefone.length === 11) {
            return telefone.replace(/^(\d{2})(\d{5})(\d{4})$/, '($1) $2-$3');
        } else if (telefone.length === 10) {
            return telefone.replace(/^(\d{2})(\d{4})(\d{4})$/, '($1) $2-$3');
        }
        
        return telefone;
    }

    formatarMoeda(valor) {
        valor = parseFloat(valor) || 0;
        return valor.toLocaleString('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        });
    }

    converterMoedaParaDecimal(valor) {
        return parseFloat(valor.replace(/[^\d,-]/g, '').replace(',', '.'));
    }
}

// Instância global do validador
const validador = new ValidadorFormulario();

// Aplicar máscaras
function aplicarMascaras() {
    // Máscara para CNPJ
    const cnpjInputs = document.querySelectorAll('[data-mask="cnpj"]');
    cnpjInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.length <= 14) {
                value = value.replace(/^(\d{2})(\d)/, '$1.$2');
                value = value.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
                value = value.replace(/\.(\d{3})(\d)/, '.$1/$2');
                value = value.replace(/(\d{4})(\d)/, '$1-$2');
                e.target.value = value.substring(0, 18);
            }
        });
    });

    // Máscara para CPF
    const cpfInputs = document.querySelectorAll('[data-mask="cpf"]');
    cpfInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.length <= 11) {
                value = value.replace(/^(\d{3})(\d)/, '$1.$2');
                value = value.replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3');
                value = value.replace(/\.(\d{3})(\d)/, '.$1-$2');
                e.target.value = value.substring(0, 14);
            }
        });
    });

    // Máscara para telefone
    const telefoneInputs = document.querySelectorAll('[data-mask="telefone"]');
    telefoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.length <= 11) {
                if (value.length <= 10) {
                    value = value.replace(/^(\d{2})(\d)/, '($1) $2');
                    value = value.replace(/(\d{4})(\d)/, '$1-$2');
                } else {
                    value = value.replace(/^(\d{2})(\d)/, '($1) $2');
                    value = value.replace(/(\d{5})(\d)/, '$1-$2');
                }
                e.target.value = value.substring(0, 15);
            }
        });
    });

    // Máscara para moeda
    const moedaInputs = document.querySelectorAll('[data-mask="moeda"]');
    moedaInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.length > 0) {
                value = (parseInt(value) / 100).toFixed(2);
                e.target.value = value.replace('.', ',');
            }
        });

        // Formatar ao perder o foco
        input.addEventListener('blur', function(e) {
            let value = parseFloat(e.target.value.replace(/[^\d,-]/g, '').replace(',', '.')) || 0;
            e.target.value = value.toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        });
    });
}

// Inicializar máscaras quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', aplicarMascaras);