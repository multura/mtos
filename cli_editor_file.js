let currentFile = '';
let isModified = false;
let originalContent = '';

function initNano(file) {
    currentFile = file;
    const editor = document.getElementById('editor');
    originalContent = editor.value;
    
    editor.addEventListener('input', function() {
        checkModified();
    });
    
    editor.addEventListener('keydown', function(e) {
        // Tab support
        if (e.key === 'Tab') {
            e.preventDefault();
            const start = this.selectionStart;
            const end = this.selectionEnd;
            this.value = this.value.substring(0, start) + '        ' + this.value.substring(end);
            this.selectionStart = this.selectionEnd = start + 8;
        }
        
        // Ctrl+O для сохранения
        if ((e.ctrlKey || e.metaKey) && e.key === 'o') {
            e.preventDefault();
            saveFile();
        }
        
        // Ctrl+X для выхода
        if ((e.ctrlKey || e.metaKey) && e.key === 'x') {
            e.preventDefault();
            exitNano();
        }
        
        // Ctrl+G для справки
        if ((e.ctrlKey || e.metaKey) && e.key === 'g') {
            e.preventDefault();
            alert('NANO - CLI редактор файлов\n\nГорячие клавиши:\nCtrl+O - Сохранить\nCtrl+X - Выход\nCtrl+G - Справка');
        }
    });
    
    checkModified();
    editor.focus();
}

function checkModified() {
    const editor = document.getElementById('editor');
    const content = editor.value;
    
    if (content !== originalContent) {
        if (!isModified) {
            isModified = true;
            document.getElementById('status').textContent = '[Изменен]';
        }
    } else {
        if (isModified) {
            isModified = false;
            document.getElementById('status').textContent = 'Готов';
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

function exitNano() {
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
