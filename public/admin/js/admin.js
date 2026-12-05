const { createApp, ref, onMounted, nextTick } = Vue;

axios.defaults.baseURL = '/api';
axios.interceptors.response.use(
    response => response.data,
    error => {
        if (error.response && error.response.status === 401) {
            app && app.unmount();
            window.location.reload();
        }
        return Promise.reject(error);
    }
);

const LoginPage = {
    template: `
        <div class="login-container">
            <div class="login-box">
                <div class="login-header">
                    <div class="logo">溯</div>
                    <h1>溯源系统管理后台</h1>
                    <p>请输入管理员账号登录</p>
                </div>
                <el-form :model="form" class="login-form" @submit.prevent="handleLogin">
                    <el-form-item>
                        <el-input v-model="form.username" placeholder="用户名" prefix-icon="User" size="large"></el-input>
                    </el-form-item>
                    <el-form-item>
                        <el-input v-model="form.password" type="password" placeholder="密码" prefix-icon="Lock" size="large" show-password @keyup.enter="handleLogin"></el-input>
                    </el-form-item>
                    <el-form-item>
                        <el-button type="primary" class="login-btn" :loading="loading" @click="handleLogin">登 录</el-button>
                    </el-form-item>
                </el-form>
            </div>
        </div>
    `,
    setup() {
        const form = ref({ username: '', password: '' });
        const loading = ref(false);

        const handleLogin = async () => {
            loading.value = true;
            try {
                const res = await axios.post('/auth/login', form.value);
                if (res.success) {
                    localStorage.setItem('admin_token', '1');
                    window.location.reload();
                } else {
                    ElementPlus.ElMessage.error(res.message);
                }
            } catch (e) {
                ElementPlus.ElMessage.error('登录失败，请重试');
            }
            loading.value = false;
        };

        return { form, loading, handleLogin };
    }
};

const DashboardPage = {
    template: `
        <div>
            <div class="stat-cards">
                <div class="stat-card">
                    <div class="stat-icon blue">&#128065;</div>
                    <div class="stat-info">
                        <h3>{{ stats.today_scans || 0 }}</h3>
                        <p>今日扫码</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">&#128200;</div>
                    <div class="stat-info">
                        <h3>{{ stats.total_scans || 0 }}</h3>
                        <p>累计扫码</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">&#128230;</div>
                    <div class="stat-info">
                        <h3>{{ stats.total_products || 0 }}</h3>
                        <p>产品总数</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple">&#128196;</div>
                    <div class="stat-info">
                        <h3>{{ stats.total_batches || 0 }}</h3>
                        <p>批次总数</p>
                    </div>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;">
                <div class="data-card">
                    <div class="data-card-header"><h3>扫码趋势</h3></div>
                    <div id="trendChart" class="chart-container"></div>
                </div>
                <div class="data-card">
                    <div class="data-card-header"><h3>热门产品</h3></div>
                    <el-table :data="stats.top_products || []" size="small">
                        <el-table-column type="index" label="#" width="50"></el-table-column>
                        <el-table-column prop="product_name" label="产品名称"></el-table-column>
                        <el-table-column prop="scan_count" label="扫码次数" width="100"></el-table-column>
                    </el-table>
                </div>
            </div>
            <div class="data-card">
                <div class="data-card-header"><h3>最新扫码记录</h3></div>
                <el-table :data="stats.latest_records || []" size="small">
                    <el-table-column prop="code" label="溯源码" width="180"></el-table-column>
                    <el-table-column prop="product_name" label="产品名称"></el-table-column>
                    <el-table-column prop="scanned_at" label="扫码时间" width="180"></el-table-column>
                </el-table>
            </div>
        </div>
    `,
    setup() {
        const stats = ref({});
        const loadStats = async () => {
            const res = await axios.get('/dashboard');
            stats.value = res.data || {};
            nextTick(() => renderChart());
        };
        const renderChart = () => {
            const chart = echarts.init(document.getElementById('trendChart'));
            const dailyStats = stats.value.daily_stats || [];
            chart.setOption({
                tooltip: { trigger: 'axis' },
                xAxis: { type: 'category', data: dailyStats.map(d => d.date) },
                yAxis: { type: 'value' },
                series: [{ data: dailyStats.map(d => d.count), type: 'line', smooth: true, itemStyle: { color: '#1E3A8A' }, areaStyle: { color: { type: 'linear', x: 0, y: 0, x2: 0, y2: 1, colorStops: [{ offset: 0, color: 'rgba(30,58,138,0.3)' }, { offset: 1, color: 'rgba(30,58,138,0.05)' }] } } }]
            });
        };
        onMounted(loadStats);
        return { stats };
    }
};

const ProductPage = {
    template: `
        <div>
            <div class="search-bar">
                <el-form :inline="true">
                    <el-form-item label="关键词"><el-input v-model="keyword" placeholder="产品名称" clearable></el-input></el-form-item>
                    <el-form-item><el-button type="primary" @click="loadData">&#128269; 搜索</el-button></el-form-item>
                    <el-form-item><el-button type="success" @click="showAdd">&#10133; 新增产品</el-button></el-form-item>
                </el-form>
            </div>
            <div class="table-card">
                <el-table :data="products" v-loading="loading">
                    <el-table-column prop="id" label="ID" width="80"></el-table-column>
                    <el-table-column prop="name" label="产品名称"></el-table-column>
                    <el-table-column prop="specification" label="规格型号" width="120"></el-table-column>
                    <el-table-column prop="category" label="分类" width="120"></el-table-column>
                    <el-table-column prop="created_at" label="创建时间" width="180"></el-table-column>
                    <el-table-column label="操作" width="150">
                        <template #default="scope">
                            <el-button size="small" @click="showEdit(scope.row)">编辑</el-button>
                            <el-button size="small" type="danger" @click="handleDelete(scope.row)">删除</el-button>
                        </template>
                    </el-table-column>
                </el-table>
                <div class="pagination-wrapper">
                    <el-pagination v-model:current-page="page" :page-size="20" :total="total" layout="total, prev, pager, next" @current-change="loadData"></el-pagination>
                </div>
            </div>
            <el-dialog v-model="dialogVisible" :title="isEdit ? '编辑产品' : '新增产品'" width="500px">
                <el-form :model="formData" label-width="80px">
                    <el-form-item label="产品名称" required><el-input v-model="formData.name"></el-input></el-form-item>
                    <el-form-item label="规格型号"><el-input v-model="formData.specification"></el-input></el-form-item>
                    <el-form-item label="分类"><el-input v-model="formData.category"></el-input></el-form-item>
                    <el-form-item label="描述"><el-input v-model="formData.description" type="textarea" rows="3"></el-input></el-form-item>
                </el-form>
                <template #footer><el-button @click="dialogVisible=false">取消</el-button><el-button type="primary" @click="handleSave">保存</el-button></template>
            </el-dialog>
        </div>
    `,
    setup() {
        const products = ref([]);
        const loading = ref(false);
        const keyword = ref('');
        const page = ref(1);
        const total = ref(0);
        const dialogVisible = ref(false);
        const isEdit = ref(false);
        const editId = ref(null);
        const formData = ref({ name: '', specification: '', category: '', description: '' });

        const loadData = async () => {
            loading.value = true;
            try {
                const res = await axios.get('/products', { params: { keyword: keyword.value, page: page.value } });
                products.value = res.data.items;
                total.value = res.data.total;
            } finally { loading.value = false; }
        };
        const showAdd = () => { formData.value = { name: '', specification: '', category: '', description: '' }; isEdit.value = false; dialogVisible.value = true; };
        const showEdit = (row) => { formData.value = { ...row }; isEdit.value = true; editId.value = row.id; dialogVisible.value = true; };
        const handleSave = async () => {
            if (!formData.value.name) { ElementPlus.ElMessage.error('产品名称不能为空'); return; }
            try {
                if (isEdit.value) { await axios.put('/products/' + editId.value, formData.value); ElementPlus.ElMessage.success('更新成功'); }
                else { await axios.post('/products/create', formData.value); ElementPlus.ElMessage.success('创建成功'); }
                dialogVisible.value = false;
                loadData();
            } catch (e) { ElementPlus.ElMessage.error('操作失败'); }
        };
        const handleDelete = async (row) => {
            try {
                await ElementPlus.ElMessageBox.confirm('确认删除该产品？');
                await axios.delete('/products/' + row.id);
                ElementPlus.ElMessage.success('删除成功');
                loadData();
            } catch (e) {}
        };
        onMounted(loadData);
        return { products, loading, keyword, page, total, dialogVisible, isEdit, formData, loadData, showAdd, showEdit, handleSave, handleDelete };
    }
};

const QrcodePage = {
    template: `
        <div>
            <div class="search-bar">
                <el-form :inline="true">
                    <el-form-item><el-button type="primary" @click="showGenerate">&#128230; 批量生成二维码</el-button></el-form-item>
                </el-form>
            </div>
            <div class="table-card">
                <el-table :data="batches" v-loading="loading">
                    <el-table-column prop="id" label="批次ID" width="100"></el-table-column>
                    <el-table-column prop="product_name" label="产品名称"></el-table-column>
                    <el-table-column prop="batch_number" label="批次号" width="150"></el-table-column>
                    <el-table-column prop="quantity" label="生成数量" width="100"></el-table-column>
                    <el-table-column label="状态" width="100">
                        <template #default="scope">
                            <el-tag :type="scope.row.status===2?'success':'info'">{{ scope.row.status===2?'已完成':'生成中' }}</el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column prop="created_at" label="创建时间" width="180"></el-table-column>
                    <el-table-column label="操作" width="280">
                        <template #default="scope">
                            <el-button size="small" type="primary" @click="viewScanRecords(scope.row)">查看扫码记录</el-button>
                            <el-button size="small" @click="handleDownload(scope.row)" :disabled="scope.row.status!==2">下载ZIP</el-button>
                            <el-button size="small" @click="handleExport(scope.row)" :disabled="scope.row.status!==2">导出CSV</el-button>
                        </template>
                    </el-table-column>
                </el-table>
                <div class="pagination-wrapper">
                    <el-pagination v-model:current-page="page" :page-size="20" :total="total" layout="total, prev, pager, next" @current-change="loadData"></el-pagination>
                </div>
            </div>
            <el-dialog v-model="generateVisible" title="批量生成二维码" width="600px">
                <el-form :model="genForm" label-width="100px" class="generate-form">
                    <el-form-item label="选择产品" required>
                        <el-select v-model="genForm.product_id" placeholder="请选择产品" style="width:100%">
                            <el-option v-for="p in productList" :key="p.id" :label="p.name" :value="p.id"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="批次号" required><el-input v-model="genForm.batch_number" placeholder="如：BATCH20250119"></el-input></el-form-item>
                    <el-form-item label="生成数量" required><el-input-number v-model="genForm.quantity" :min="1" :max="100000" style="width:100%"></el-input-number></el-form-item>
                    <el-form-item label="编码前缀"><el-input v-model="genForm.prefix" placeholder="默认：TR"></el-input></el-form-item>
                </el-form>
                <template #footer><el-button @click="generateVisible=false">取消</el-button><el-button type="primary" @click="handleGenerate" :loading="generating">生成</el-button></template>
            </el-dialog>
            <el-dialog v-model="scanRecordsVisible" width="85%" class="scan-records-dialog" :show-close="true" destroy-on-close>
                <template #header>
                    <div class="dialog-header">
                        <span style="font-size:24px;">&#128202;</span>
                        <h3>批次扫码记录</h3>
                        <span class="batch-tag">{{ currentBatch.batch_number }}</span>
                    </div>
                </template>
                <div v-if="currentBatch.batch_number">
                    <div class="stat-row">
                        <div class="stat-item">
                            <div class="stat-value">{{ currentBatch.total_codes }}</div>
                            <div class="stat-label">溯源码总数</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value">{{ scanStats.scanned_codes_count }}</div>
                            <div class="stat-label">已扫码数</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value">{{ scanStats.scanned_rate }}</div>
                            <div class="stat-label">扫码率</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value">{{ scanStats.total_scans }}</div>
                            <div class="stat-label">总扫码次数</div>
                        </div>
                    </div>
                    <el-descriptions :column="3" border class="batch-stats" size="small">
                        <el-descriptions-item label="首次扫码时间" :span="3">{{ scanStats.first_scan_time || '暂无扫码记录' }}</el-descriptions-item>
                        <el-descriptions-item label="最后扫码时间" :span="3">{{ scanStats.last_scan_time || '暂无扫码记录' }}</el-descriptions-item>
                        <el-descriptions-item label="产品" :span="3">{{ currentBatch.product_name || '-' }}</el-descriptions-item>
                    </el-descriptions>
                    
                    <div class="section-title">扫码明细</div>
                    <el-table :data="scanRecords" v-loading="scanLoading" class="scan-detail-table" stripe>
                        <el-table-column type="index" label="#" width="60"></el-table-column>
                        <el-table-column prop="code" label="溯源码" width="220" show-overflow-tooltip>
                            <template #default="scope">
                                <el-tag size="small" type="info" effect="plain">{{ scope.row.code }}</el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column prop="product_name" label="产品名称" width="150"></el-table-column>
                        <el-table-column prop="scan_count" label="总扫码次数" width="120" align="center">
                            <template #default="scope">
                                <el-tag :type="scope.row.scan_count > 10 ? 'success' : scope.row.scan_count > 0 ? 'warning' : 'info'" size="small">
                                    {{ scope.row.scan_count }} 次
                                </el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column prop="first_scan_at" label="首次扫码" width="180">
                            <template #default="scope">
                                <span :style="{color: scope.row.first_scan_at ? '#666' : '#ccc'}">{{ scope.row.first_scan_at || '-' }}</span>
                            </template>
                        </el-table-column>
                        <el-table-column prop="last_scan_at" label="最后扫码" width="180">
                            <template #default="scope">
                                <span :style="{color: scope.row.last_scan_at ? '#666' : '#ccc'}">{{ scope.row.last_scan_at || '-' }}</span>
                            </template>
                        </el-table-column>
                        <el-table-column prop="scanned_at" label="本次扫码时间" width="180"></el-table-column>
                    </el-table>
                    <div class="pagination-wrapper" style="margin-top:16px;">
                        <el-pagination v-model:current-page="scanPage" :page-size="50" :total="scanTotal" layout="total, sizes, prev, pager, next" @current-change="loadScanRecords" @size-change="loadScanRecords" :page-sizes="[20, 50, 100, 200]"></el-pagination>
                    </div>
                </div>
                <template #footer>
                    <el-button @click="scanRecordsVisible=false">关闭</el-button>
                </template>
            </el-dialog>
        </div>
    `,
    setup() {
        const batches = ref([]);
        const loading = ref(false);
        const page = ref(1);
        const total = ref(0);
        const productList = ref([]);
        const generateVisible = ref(false);
        const generating = ref(false);
        const genForm = ref({ product_id: '', batch_number: '', quantity: 100, prefix: 'TR' });
        const scanRecordsVisible = ref(false);
        const scanLoading = ref(false);
        const currentBatch = ref({});
        const scanRecords = ref([]);
        const scanStats = ref({});
        const scanPage = ref(1);
        const scanTotal = ref(0);

        const loadData = async () => {
            loading.value = true;
            try {
                const res = await axios.get('/qrcodes/list', { params: { page: page.value } });
                batches.value = res.data.items;
                total.value = res.data.total;
            } finally { loading.value = false; }
        };
        const loadProducts = async () => {
            const res = await axios.get('/products', { params: { page: 1, per_page: 1000 } });
            productList.value = res.data.items;
        };
        const showGenerate = () => { genForm.value = { product_id: '', batch_number: 'BATCH' + new Date().toISOString().slice(0,10).replace(/-/g,''), quantity: 100, prefix: 'TR' }; generateVisible.value = true; };
        const handleGenerate = async () => {
            if (!genForm.value.product_id) { ElementPlus.ElMessage.error('请选择产品'); return; }
            if (!genForm.value.batch_number) { ElementPlus.ElMessage.error('请输入批次号'); return; }
            generating.value = true;
            try {
                const res = await axios.post('/qrcodes/generate', genForm.value);
                if (res.success) {
                    ElementPlus.ElMessage.success('生成成功');
                    generateVisible.value = false;
                    loadData();
                } else {
                    ElementPlus.ElMessage.error(res.message);
                }
            } catch (e) { ElementPlus.ElMessage.error('生成失败'); }
            generating.value = false;
        };
        const handleDownload = (row) => { window.open('/api/qrcodes/download/' + row.id); };
        const handleExport = (row) => { window.open('/api/qrcodes/export/' + row.id); };
        
        const viewScanRecords = (row) => {
            currentBatch.value = { id: row.id, batch_number: row.batch_number, total_codes: row.quantity, product_name: row.product_name };
            scanRecordsVisible.value = true;
            scanPage.value = 1;
            loadScanRecords();
        };
        
        const loadScanRecords = async () => {
            scanLoading.value = true;
            try {
                const res = await axios.get('/qrcodes/scan-records/' + currentBatch.value.id, { 
                    params: { page: scanPage.value } 
                });
                const data = res.data;
                scanRecords.value = data.records.items;
                scanTotal.value = data.records.total;
                scanStats.value = {
                    total_scans: data.stats.total_scans,
                    scanned_codes_count: data.stats.scanned_codes_count,
                    first_scan_time: data.stats.first_scan_time,
                    last_scan_time: data.stats.last_scan_time,
                    scanned_rate: currentBatch.value.total_codes > 0 
                        ? Math.round((data.stats.scanned_codes_count / currentBatch.value.total_codes) * 100) + '%' 
                        : '0%',
                };
            } catch (e) { ElementPlus.ElMessage.error('加载扫码记录失败'); }
            scanLoading.value = false;
        };
        
        onMounted(() => { loadData(); loadProducts(); });
        return { batches, loading, page, total, productList, generateVisible, generating, genForm, scanRecordsVisible, scanLoading, currentBatch, scanRecords, scanStats, scanPage, scanTotal, loadData, showGenerate, handleGenerate, handleDownload, handleExport, viewScanRecords, loadScanRecords };
    }
};

const ScanRecordPage = {
    template: `
        <div class="empty-state">
            <div class="empty-icon">&#128202;</div>
            <h3>扫码记录已移除</h3>
            <p>扫码记录功能已整合到二维码管理中，请查看对应批次的扫码详情。</p>
        </div>
    `,
    setup() {
        return {};
    }
};

const UsersPage = {
    template: `
        <div>
            <div class="search-bar">
                <el-form :inline="true">
                    <el-form-item label="关键词"><el-input v-model="keyword" placeholder="用户名/姓名" clearable></el-input></el-form-item>
                    <el-form-item><el-button type="primary" @click="loadData">&#128269; 搜索</el-button></el-form-item>
                    <el-form-item><el-button type="success" @click="showAdd">&#10133; 新增用户</el-button></el-form-item>
                </el-form>
            </div>
            <div class="table-card">
                <el-table :data="users" v-loading="loading">
                    <el-table-column prop="id" label="ID" width="80"></el-table-column>
                    <el-table-column prop="username" label="用户名" width="120"></el-table-column>
                    <el-table-column prop="real_name" label="姓名" width="120"></el-table-column>
                    <el-table-column prop="role_name" label="角色" width="120">
                        <template #default="scope">
                            <el-tag :type="scope.row.role==='admin'?'danger':scope.row.role==='operator'?'warning':'info'" size="small">{{ scope.row.role_name }}</el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column label="状态" width="80">
                        <template #default="scope">
                            <el-tag :type="scope.row.status===1?'success':'danger'" size="small">{{ scope.row.status===1?'启用':'禁用' }}</el-tag>
                        </template>
                    </el-table-column>
                    <el-table-column prop="last_login_at" label="最后登录" width="180"></el-table-column>
                    <el-table-column prop="created_at" label="创建时间" width="180"></el-table-column>
                    <el-table-column label="操作" width="200">
                        <template #default="scope">
                            <el-button size="small" @click="showEdit(scope.row)">编辑</el-button>
                            <el-button size="small" type="danger" @click="handleDelete(scope.row)" :disabled="scope.row.username==='admin'">删除</el-button>
                        </template>
                    </el-table-column>
                </el-table>
                <div class="pagination-wrapper">
                    <el-pagination v-model:current-page="page" :page-size="20" :total="total" layout="total, prev, pager, next" @current-change="loadData"></el-pagination>
                </div>
            </div>
            <el-dialog v-model="dialogVisible" :title="isEdit ? '编辑用户' : '新增用户'" width="500px">
                <el-form :model="formData" label-width="80px">
                    <el-form-item label="用户名" required v-if="!isEdit"><el-input v-model="formData.username" placeholder="请输入用户名"></el-input></el-form-item>
                    <el-form-item label="密码" :required="!isEdit"><el-input v-model="formData.password" type="password" show-password :placeholder="isEdit?'留空不修改':'请输入密码'"></el-input></el-form-item>
                    <el-form-item label="姓名"><el-input v-model="formData.real_name"></el-input></el-form-item>
                    <el-form-item label="角色" required>
                        <el-select v-model="formData.role" style="width:100%">
                            <el-option v-for="r in roles" :key="r.value" :label="r.label" :value="r.value"></el-option>
                        </el-select>
                    </el-form-item>
                    <el-form-item label="状态">
                        <el-switch v-model="formData.status" :active-value="1" :inactive-value="0"></el-switch>
                    </el-form-item>
                </el-form>
                <template #footer><el-button @click="dialogVisible=false">取消</el-button><el-button type="primary" @click="handleSave">保存</el-button></template>
            </el-dialog>
        </div>
    `,
    setup() {
        const users = ref([]);
        const loading = ref(false);
        const keyword = ref('');
        const page = ref(1);
        const total = ref(0);
        const dialogVisible = ref(false);
        const isEdit = ref(false);
        const editId = ref(null);
        const formData = ref({ username: '', password: '', real_name: '', role: 'operator', status: 1 });
        const roles = ref([]);

        const loadData = async () => {
            loading.value = true;
            try {
                const res = await axios.get('/users', { params: { keyword: keyword.value, page: page.value } });
                users.value = res.data.items;
                total.value = res.data.total;
            } finally { loading.value = false; }
        };
        const loadRoles = async () => {
            const res = await axios.get('/users/roles');
            roles.value = res.data.roles;
        };
        const showAdd = () => { formData.value = { username: '', password: '', real_name: '', role: 'operator', status: 1 }; isEdit.value = false; dialogVisible.value = true; };
        const showEdit = (row) => { formData.value = { ...row, password: '' }; isEdit.value = true; editId.value = row.id; dialogVisible.value = true; };
        const handleSave = async () => {
            if (!isEdit.value && !formData.value.username) { ElementPlus.ElMessage.error('用户名不能为空'); return; }
            if (!isEdit.value && !formData.value.password) { ElementPlus.ElMessage.error('密码不能为空'); return; }
            try {
                if (isEdit.value) { await axios.put('/users/' + editId.value, formData.value); ElementPlus.ElMessage.success('更新成功'); }
                else { await axios.post('/users/create', formData.value); ElementPlus.ElMessage.success('创建成功'); }
                dialogVisible.value = false;
                loadData();
            } catch (e) { ElementPlus.ElMessage.error('操作失败'); }
        };
        const handleDelete = async (row) => {
            try {
                await ElementPlus.ElMessageBox.confirm('确认删除该用户？');
                await axios.delete('/users/' + row.id);
                ElementPlus.ElMessage.success('删除成功');
                loadData();
            } catch (e) {}
        };
        onMounted(() => { loadData(); loadRoles(); });
        return { users, loading, keyword, page, total, dialogVisible, isEdit, formData, roles, loadData, showAdd, showEdit, handleSave, handleDelete };
    }
};

const PermissionsPage = {
    template: `
        <div>
            <div class="data-card">
                <div class="data-card-header"><h3>角色权限配置</h3></div>
                <el-alert type="info" :closable="false" style="margin-bottom:20px;">
                    <template #default>为不同角色分配操作权限，修改后立即生效。超级管理员权限不可修改。</template>
                </el-alert>
                <el-tabs v-model="activeRole" type="border-card" @tab-click="loadRolePerms">
                    <el-tab-pane v-for="role in editableRoles" :key="role.value" :label="role.label + '（' + role.desc + '）'" :name="role.value"></el-tab-pane>
                </el-tabs>
                <div style="margin-top:20px;">
                    <el-checkbox-group v-model="selectedPerms">
                        <el-row :gutter="16">
                            <el-col :span="8" v-for="perm in allPermissions" :key="perm.value" style="margin-bottom:12px;">
                                <el-checkbox :label="perm.value" :disabled="activeRole==='admin'">{{ perm.label }}</el-checkbox>
                            </el-col>
                        </el-row>
                    </el-checkbox-group>
                    <div style="margin-top:20px;">
                        <el-button type="primary" @click="handleSave" :loading="saving" :disabled="activeRole==='admin'">保存权限配置</el-button>
                    </div>
                </div>
            </div>
        </div>
    `,
    setup() {
        const activeRole = ref('operator');
        const selectedPerms = ref([]);
        const saving = ref(false);
        const roles = ref([]);
        const permsData = ref({});
        const editableRoles = ref([]);
        const allPermissions = ref([
            { value: 'dashboard:view', label: '查看数据仪表盘' },
            { value: 'products:view', label: '查看产品列表' },
            { value: 'products:create', label: '新增产品' },
            { value: 'products:edit', label: '编辑产品' },
            { value: 'products:delete', label: '删除产品' },
            { value: 'qrcodes:view', label: '查看二维码批次' },
            { value: 'qrcodes:generate', label: '生成二维码' },
            { value: 'qrcodes:download', label: '下载二维码ZIP' },
            { value: 'qrcodes:export', label: '导出二维码CSV' },
            { value: 'settings:view', label: '查看系统设置' },
            { value: 'settings:edit', label: '修改系统设置' },
            { value: 'users:manage', label: '管理用户和权限' },
        ]);

        const loadRoles = async () => {
            const res = await axios.get('/users/roles');
            roles.value = res.data.roles;
            permsData.value = res.data.permissions;
            editableRoles.value = roles.value.filter(r => r.value !== 'admin');
            loadRolePerms();
        };
        const loadRolePerms = () => {
            selectedPerms.value = permsData.value[activeRole.value] || [];
        };
        const handleSave = async () => {
            if (activeRole.value === 'admin') { ElementPlus.ElMessage.warning('不能修改超级管理员权限'); return; }
            saving.value = true;
            try {
                await axios.put('/users/permissions', { role: activeRole.value, permissions: selectedPerms.value });
                ElementPlus.ElMessage.success('权限更新成功');
                loadRoles();
            } catch (e) { ElementPlus.ElMessage.error('保存失败'); }
            saving.value = false;
        };
        onMounted(loadRoles);
        return { activeRole, selectedPerms, saving, editableRoles, allPermissions, handleSave, loadRolePerms };
    }
};

const SettingsPage = {
    template: `
        <div>
            <div class="data-card">
                <div class="data-card-header"><h3>企业信息设置</h3></div>
                <el-form :model="form" label-width="100px" class="settings-form">
                    <el-form-item label="企业名称"><el-input v-model="form.company_name"></el-input></el-form-item>
                    <el-form-item label="企业地址"><el-input v-model="form.company_address"></el-input></el-form-item>
                    <el-form-item label="联系电话"><el-input v-model="form.company_phone"></el-input></el-form-item>
                    <el-form-item>
                        <el-button type="primary" @click="handleSave" :loading="saving">保存设置</el-button>
                    </el-form-item>
                </el-form>
            </div>
            <div class="data-card">
                <div class="data-card-header"><h3>二维码设置</h3></div>
                <el-alert type="info" :closable="false" style="margin-bottom:20px;">
                    <template #default>生成的二维码中包含完整URL，扫码后跳转到溯源页面。更改域名后需重新生成二维码。</template>
                </el-alert>
                <el-form :model="qrForm" label-width="120px" class="settings-form">
                    <el-form-item label="溯源域名">
                        <el-input v-model="qrForm.app_url" placeholder="如：https://trace.example.com"></el-input>
                    </el-form-item>
                    <el-form-item label="前景色">
                        <el-color-picker v-model="qrForm.foreground_color" show-alpha></el-color-picker>
                        <span style="margin-left:12px;color:#999;">二维码图案颜色</span>
                    </el-form-item>
                    <el-form-item label="背景色">
                        <el-color-picker v-model="qrForm.background_color" show-alpha></el-color-picker>
                        <span style="margin-left:12px;color:#999;">二维码背景颜色</span>
                    </el-form-item>
                    <el-form-item label="尺寸(px)">
                        <el-input-number v-model="qrForm.size" :min="200" :max="1000" :step="50"></el-input-number>
                    </el-form-item>
                    <el-form-item label="静区模块数">
                        <el-input-number v-model="qrForm.quiet_zone" :min="0" :max="10"></el-input-number>
                        <span style="margin-left:12px;color:#999;">二维码周围空白模块数，建议≥4</span>
                    </el-form-item>
                    <el-form-item>
                        <el-button type="primary" @click="handleSaveQr" :loading="qrSaving">保存设置</el-button>
                    </el-form-item>
                </el-form>
            </div>
            <div class="data-card">
                <div class="data-card-header"><h3>修改密码</h3></div>
                <el-form :model="pwdForm" label-width="100px" class="settings-form">
                    <el-form-item label="原密码"><el-input v-model="pwdForm.old_password" type="password" show-password></el-input></el-form-item>
                    <el-form-item label="新密码"><el-input v-model="pwdForm.new_password" type="password" show-password></el-input></el-form-item>
                    <el-form-item label="确认密码"><el-input v-model="pwdForm.confirm_password" type="password" show-password></el-input></el-form-item>
                    <el-form-item>
                        <el-button type="primary" @click="handleChangePwd" :loading="pwdLoading">修改密码</el-button>
                    </el-form-item>
                </el-form>
            </div>
        </div>
    `,
    setup() {
        const form = ref({ company_name: '', company_address: '', company_phone: '' });
        const saving = ref(false);
        const qrForm = ref({ app_url: '', foreground_color: '#000000', background_color: '#FFFFFF', size: 300, quiet_zone: 4 });
        const qrSaving = ref(false);
        const pwdForm = ref({ old_password: '', new_password: '', confirm_password: '' });
        const pwdLoading = ref(false);

        const loadSettings = async () => {
            const res = await axios.get('/settings/company');
            if (res.data) form.value = res.data;
            const res2 = await axios.get('/settings/qrcode');
            if (res2.data) qrForm.value = res2.data;
        };
        const handleSave = async () => {
            saving.value = true;
            try {
                await axios.put('/settings/company', form.value);
                ElementPlus.ElMessage.success('保存成功');
            } catch (e) { ElementPlus.ElMessage.error('保存失败'); }
            saving.value = false;
        };
        const handleSaveQr = async () => {
            qrSaving.value = true;
            try {
                await axios.put('/settings/qrcode', qrForm.value);
                ElementPlus.ElMessage.success('保存成功，下次生成时生效');
            } catch (e) { ElementPlus.ElMessage.error('保存失败'); }
            qrSaving.value = false;
        };
        const handleChangePwd = async () => {
            if (!pwdForm.value.old_password || !pwdForm.value.new_password) {
                ElementPlus.ElMessage.error('请填写完整'); return;
            }
            if (pwdForm.value.new_password !== pwdForm.value.confirm_password) {
                ElementPlus.ElMessage.error('两次密码不一致'); return;
            }
            pwdLoading.value = true;
            try {
                await axios.post('/auth/change-password', pwdForm.value);
                ElementPlus.ElMessage.success('密码修改成功');
                pwdForm.value = { old_password: '', new_password: '', confirm_password: '' };
            } catch (e) { ElementPlus.ElMessage.error('修改失败'); }
            pwdLoading.value = false;
        };
        onMounted(loadSettings);
        return { form, saving, qrForm, qrSaving, pwdForm, pwdLoading, handleSave, handleSaveQr, handleChangePwd };
    }
};

const AdminLayout = {
    template: `
        <div class="admin-layout">
            <div class="sidebar">
                <div class="sidebar-logo">
                    <div class="logo-icon">溯</div>
                    <h2>溯源管理</h2>
                </div>
                <div class="sidebar-menu">
                    <div class="menu-item" :class="{active: currentPage==='dashboard'}" @click="currentPage='dashboard'">
                        <span class="icon">&#128200;</span> 数据仪表盘
                    </div>
                    <div class="menu-item" :class="{active: currentPage==='products'}" @click="currentPage='products'">
                        <span class="icon">&#128230;</span> 产品管理
                    </div>
                    <div class="menu-item" :class="{active: currentPage==='qrcodes'}" @click="currentPage='qrcodes'">
                        <span class="icon">&#128231;</span> 二维码管理
                    </div>
                    <div class="menu-item" :class="{active: currentPage==='users'}" @click="currentPage='users'">
                        <span class="icon">&#128101;</span> 用户管理
                    </div>
                    <div class="menu-item" :class="{active: currentPage==='permissions'}" @click="currentPage='permissions'">
                        <span class="icon">&#128274;</span> 权限管理
                    </div>
                    <div class="menu-item" :class="{active: currentPage==='settings'}" @click="currentPage='settings'">
                        <span class="icon">&#9881;&#65039;</span> 系统设置
                    </div>
                    <div class="menu-item" @click="handleLogout">
                        <span class="icon">&#128682;</span> 退出登录
                    </div>
                </div>
            </div>
            <div class="main-content">
                <div class="top-bar">
                    <h3>{{ pageTitle }}</h3>
                    <span>管理员</span>
                </div>
                <div class="page-content">
                    <dashboard-page v-if="currentPage==='dashboard'"></dashboard-page>
                    <product-page v-if="currentPage==='products'"></product-page>
                    <qrcode-page v-if="currentPage==='qrcodes'"></qrcode-page>
                    <users-page v-if="currentPage==='users'"></users-page>
                    <permissions-page v-if="currentPage==='permissions'"></permissions-page>
                    <settings-page v-if="currentPage==='settings'"></settings-page>
                </div>
            </div>
        </div>
    `,
    components: { DashboardPage, ProductPage, QrcodePage, ScanRecordPage, UsersPage, PermissionsPage, SettingsPage },
    setup() {
        const currentPage = ref('dashboard');
        const pageTitle = '数据仪表盘';
        const handleLogout = async () => {
            try { await axios.post('/auth/logout'); } catch(e) {}
            localStorage.removeItem('admin_token');
            window.location.reload();
        };
        return { currentPage, pageTitle, handleLogout };
    }
};

const app = createApp({
    components: { LoginPage, AdminLayout },
    setup() {
        const isLoggedIn = ref(!!localStorage.getItem('admin_token'));
        return { isLoggedIn };
    }
});

app.use(ElementPlus);
for (const [key, component] of Object.entries(ElementPlusIconsVue)) {
    app.component(key, component);
}
app.mount('#app');
