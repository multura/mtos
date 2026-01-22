let currentFile = '';
let isModified = false;
let originalContent = '';

function initEditor(file) {
    currentFile = file;
    const editor = document.getElementById('editor');
    originalContent = editor.value;
    
    editor.addEventListener('input', function() {
        updateStats();
        checkModified();
    });
    
    editor.addEventListener('keydown', function(e) {
        // Tab support
        if (e.key === 'Tab') {
            e.preventDefault();
            const start = this.selectionStart;
            const end = this.selectionEnd;
            this.value = this.value.substring(0, start) + '    ' + this.value.substring(end);
            this.selectionStart = this.selectionEnd = start + 4;
        }
        
        // Ctrl+S для сохранения
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            saveFile();
        }
        
        // Ctrl+X для выхода
        if ((e.ctrlKey || e.metaKey) && e.key === 'x') {
            e.preventDefault();
            exitEditor();
        }
    });
    
    updateLineNumbers();
    updateStats();
    
    editor.focus();
}

function updateLineNumbers() {
    const editor = document.getElementById('editor');
    const lineNumbers = document.getElementById('lineNumbers');
    const lines = editor.value.split('\n');
    const lineCount = lines.length;
    
    let numbers = '';
    for (let i = 1; i <= lineCount; i++) {
        numbers += i + '<br>';
    }
    
    lineNumbers.innerHTML = numbers;
}

function updateStats() {
    const editor = document.getElementById('editor');
    const content = editor.value;
    const lines = content.split('\n').length;
    const chars = content.length;
    
    document.getElementById('lineCount').textContent = lines;
    document.getElementById('charCount').textContent = chars;
    
    updateLineNumbers();
}

function checkModified() {
    const editor = document.getElementById('editor');
    const content = editor.value;
    
    if (content !== originalContent) {
        if (!isModified) {
            isModified = true;
            document.getElementById('status').textContent = '[Изменен]';
            document.getElementById('status').style.color = '#f48771';
        }
    } else {
        if (isModified) {
            isModified = false;
            document.getElementById('status').textContent = 'Готов';
            document.getElementById('status').style.color = '#4ec9b0';
        }
    }
}

function saveFile() {
    const editor = document.getElementById('editor');
    const content = editor.value;
    
    const formData = new FormData();
    formData.append('action', 'save');
    formData.append('file', currentFile);
    formData.append('content', content);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            originalContent = content;
            isModified = false;
            checkModified();
            document.getElementById('status').textContent = 'Сохранено';
            document.getElementById('status').style.color = '#4ec9b0';
            setTimeout(() => {
                document.getElementById('status').textContent = 'Готов';
            }, 2000);
        } else {
            alert('Ошибка сохранения: ' + (data.error || 'Неизвестная ошибка'));
        }
    })
    .catch(error => {
        alert('Ошибка: ' + error.message);
    });
}

function exitEditor() {
    if (isModified) {
        if (confirm('У вас есть несохраненные изменения. Выйти без сохранения?')) {
            window.close();
        }
    } else {
        window.close();
    }
}

// Предупреждение при закрытии
window.addEventListener('beforeunload', function(e) {
    if (isModified) {
        e.preventDefault();
        e.returnValue = '';
    }
});
