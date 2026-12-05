(function() {
    const code = extractCode();
    if (!code) {
        showError('请扫描有效的溯源码');
        return;
    }

    loadScanData(code);

    function extractCode() {
        var code = window.location.hash.slice(1);
        if (code) return code;
        var path = window.location.pathname;
        var match = path.match(/\/scan\/(.+)$/);
        return match ? match[1] : null;
    }

    function loadScanData(code) {
        fetch('/api/scan/' + code)
            .then(function(res) { return res.json(); })
            .then(function(res) {
                document.getElementById('loading').style.display = 'none';
                if (res.success && res.data) {
                    displayResult(res.data);
                } else {
                    showError(res.message || '查询失败');
                }
            })
            .catch(function(err) {
                document.getElementById('loading').style.display = 'none';
                showError('网络错误，请稍后重试');
            });
    }

    function displayResult(data) {
        document.getElementById('result').style.display = 'block';

        if (data.is_first_scan) {
            document.getElementById('statusIcon').innerHTML = '&#10003;';
            document.getElementById('statusText').innerHTML = '首次扫码验证通过';
        } else {
            document.getElementById('statusBanner').classList.add('warning');
            document.getElementById('statusIcon').innerHTML = '&#8635;';
            document.getElementById('statusText').innerHTML = '该溯源码已被扫码 <strong>' + data.scan_count + '</strong> 次';
        }

        document.getElementById('companyName').textContent = data.company.name || '溯源企业名称';
        document.getElementById('companyPhone').textContent = '联系电话：' + (data.company.phone || '-');
        document.getElementById('companyAddress').textContent = data.company.address || '';

        document.getElementById('productName').textContent = data.product.name || '-';
        document.getElementById('specification').textContent = data.product.specification || '-';
        document.getElementById('category').textContent = data.product.category || '-';
        document.getElementById('batchNumber').textContent = data.product.batch_number || '-';

        if (data.product.description) {
            document.getElementById('descriptionSection').style.display = 'block';
            document.getElementById('productDescription').textContent = data.product.description;
        }

        document.getElementById('scanTime').textContent = formatTime(new Date());
        document.getElementById('queryTime').textContent = formatTime(new Date());
        document.getElementById('codeDisplay').textContent = data.code;
        document.getElementById('scanCountDisplay').textContent = data.scan_count + ' 次';
    }

    function showError(message) {
        document.getElementById('loading').style.display = 'none';
        document.getElementById('error').style.display = 'block';
        document.getElementById('errorMessage').textContent = message;
    }

    function formatTime(date) {
        var y = date.getFullYear();
        var m = String(date.getMonth() + 1).padStart(2, '0');
        var d = String(date.getDate()).padStart(2, '0');
        var h = String(date.getHours()).padStart(2, '0');
        var min = String(date.getMinutes()).padStart(2, '0');
        var s = String(date.getSeconds()).padStart(2, '0');
        return y + '-' + m + '-' + d + ' ' + h + ':' + min + ':' + s;
    }
})();
