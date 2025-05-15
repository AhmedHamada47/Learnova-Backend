<html>
<head>
    <title>ESS API Tester</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/axios/dist/axios.min.js"></script>
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div id="app" class="container mx-auto px-4 py-8">
        <div class="mb-8 flex justify-between items-center">
            <h1 class="text-3xl font-bold text-gray-800">ESS API Tester</h1>
            <div class="text-sm text-gray-500">Tenant: <span class="font-semibold">@{{ currentTenant }}</span></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <!-- Endpoints Sidebar -->
            <div class="bg-white rounded-lg shadow p-4 md:col-span-1">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="endpoint-search">
                        Search Endpoints
                    </label>
                    <input 
                        id="endpoint-search" 
                        v-model="search" 
                        type="text" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" 
                        placeholder="Search...">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">
                        Categories
                    </label>
                    <div class="space-y-2">
                        <div v-for="category in categories" :key="category" class="flex items-center">
                            <button
                                @click="selectedCategory = category === selectedCategory ? null : category"
                                :class="[
                                    'w-full text-left px-3 py-2 rounded-md text-sm font-medium',
                                    selectedCategory === category 
                                        ? 'bg-blue-100 text-blue-700' 
                                        : 'text-gray-700 hover:bg-gray-100'
                                ]"
                            >
                                @{{ category }}
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="space-y-2">
                    <div v-for="endpoint in filteredEndpoints" :key="endpoint.path" 
                        class="cursor-pointer p-2 hover:bg-gray-100 rounded" 
                        @click="selectEndpoint(endpoint)"
                        :class="{'bg-blue-50 border-l-4 border-blue-500': selectedEndpoint === endpoint}">
                        <div class="flex items-center">
                            <span :class="methodBadgeClass(endpoint.method)" class="inline-block px-2 py-1 rounded text-xs mr-2">
                                @{{ endpoint.method }}
                            </span>
                            <span class="text-sm truncate">@{{ endpoint.path }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="md:col-span-3 space-y-6">
                <!-- Endpoint Panel -->
                <div v-if="selectedEndpoint" class="bg-white rounded-lg shadow">
                    <!-- Endpoint Header -->
                    <div class="p-4 border-b border-gray-200">
                        <div class="flex items-center">
                            <span :class="methodBadgeClass(selectedEndpoint.method)" class="inline-block px-2 py-1 rounded text-sm mr-2">
                                @{{ selectedEndpoint.method }}
                            </span>
                            <h2 class="text-xl font-semibold text-gray-800">@{{ selectedEndpoint.path }}</h2>
                        </div>
                        <p v-if="selectedEndpoint.description" class="mt-2 text-gray-600">@{{ selectedEndpoint.description }}</p>
                    </div>

                    <!-- URL Parameters -->
                    <div v-if="urlParams.length > 0" class="p-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-800 mb-3">URL Parameters</h3>
                        <div v-for="param in urlParams" :key="param.name" class="mb-3">
                            <label :for="'url-' + param.name" class="block text-sm font-medium text-gray-700 mb-1">
                                @{{ param.name }} <span v-if="param.required" class="text-red-500">*</span>
                            </label>
                            <input 
                                :id="'url-' + param.name" 
                                v-model="paramValues[param.name]" 
                                type="text" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                :placeholder="param.description || param.name">
                        </div>
                    </div>

                    <!-- Query Parameters -->
                    <div v-if="queryParams.length > 0" class="p-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-800 mb-3">Query Parameters</h3>
                        <div v-for="param in queryParams" :key="param.name" class="mb-3">
                            <label :for="'query-' + param.name" class="block text-sm font-medium text-gray-700 mb-1">
                                @{{ param.name }} <span v-if="param.required" class="text-red-500">*</span>
                            </label>
                            <input 
                                :id="'query-' + param.name" 
                                v-model="paramValues[param.name]" 
                                type="text" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                :placeholder="param.description || param.name">
                        </div>
                    </div>

                    <!-- Request Body -->
                    <div v-if="showRequestBody" class="p-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-800 mb-3">Request Body</h3>
                        <textarea 
                            v-model="requestBody" 
                            rows="6" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                            placeholder="Enter JSON request body..."></textarea>
                    </div>

                    <!-- Headers -->
                    <div class="p-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-800 mb-3">Headers</h3>
                        <div v-for="(value, key) in headers" :key="key" class="mb-3 flex items-center">
                            <input 
                                v-model="headerKeys[key]" 
                                type="text" 
                                class="w-1/3 px-3 py-2 border border-gray-300 rounded-l-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="Header Name">
                            <input 
                                v-model="headers[key]" 
                                type="text" 
                                class="w-2/3 px-3 py-2 border border-l-0 border-gray-300 rounded-r-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="Header Value">
                            <button @click="removeHeader(key)" class="ml-2 text-red-500 hover:text-red-700">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <button @click="addHeader" class="mt-2 px-3 py-1 bg-gray-200 hover:bg-gray-300 rounded text-sm flex items-center">
                            <i class="fas fa-plus mr-1"></i> Add Header
                        </button>
                    </div>

                    <!-- Send Request Button -->
                    <div class="p-4 flex justify-between items-center">
                        <div>
                            <label class="inline-flex items-center">
                                <input type="checkbox" v-model="displayRawResponse" class="form-checkbox h-4 w-4 text-blue-600">
                                <span class="ml-2 text-gray-700 text-sm">Display Raw Response</span>
                            </label>
                        </div>
                        <button 
                            @click="sendRequest" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50"
                            :disabled="isLoading"
                        >
                            <i class="fas fa-spinner fa-spin mr-1" v-if="isLoading"></i>
                            Send Request
                        </button>
                    </div>
                </div>

                <!-- Response Panel -->
                <div v-if="response" class="bg-white rounded-lg shadow">
                    <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                        <h2 class="text-xl font-semibold text-gray-800">Response</h2>
                        <div class="flex items-center">
                            <span :class="statusClass" class="inline-block px-2 py-1 rounded text-sm">
                                @{{ response.status }} @{{ response.statusText }}
                            </span>
                            <span class="ml-2 text-gray-500 text-sm">@{{ responseTime }}ms</span>
                        </div>
                    </div>
                    <div class="p-4">
                        <div v-if="!displayRawResponse && isJson" class="overflow-auto">
                            <pre class="text-sm"><code>@{{ formattedResponse }}</code></pre>
                        </div>
                        <div v-else class="overflow-auto">
                            <pre class="text-sm"><code>@{{ rawResponse }}</code></pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const { createApp } = Vue;

        createApp({
            data() {
                return {
                    currentTenant: window.location.hostname,
                    search: '',
                    selectedCategory: null,
                    endpoints: [
                        // Course Endpoints
                        { 
                            category: 'Courses',
                            path: '/api/courses', 
                            method: 'GET',
                            description: 'Get all courses with pagination and filtering',
                            queryParams: [
                                { name: 'page', description: 'Page number', required: false },
                                { name: 'per_page', description: 'Items per page', required: false },
                                { name: 'filter[educational_level_id]', description: 'Filter by education level', required: false },
                                { name: 'filter[educational_department_id]', description: 'Filter by department', required: false },
                                { name: 'filter[name]', description: 'Filter by name (partial match)', required: false },
                                { name: 'sort', description: 'Sort field (prefix with - for descending)', required: false },
                            ]
                        },
                        { 
                            category: 'Courses',
                            path: '/api/courses/search', 
                            method: 'GET',
                            description: 'Search for courses',
                            queryParams: [
                                { name: 'query', description: 'Search term', required: true },
                                { name: 'page', description: 'Page number', required: false },
                                { name: 'per_page', description: 'Items per page', required: false },
                                { name: 'filter[educational_level_id]', description: 'Filter by education level', required: false },
                                { name: 'filter[educational_department_id]', description: 'Filter by department', required: false },
                            ]
                        },
                        { 
                            category: 'Courses',
                            path: '/api/courses/featured', 
                            method: 'GET',
                            description: 'Get featured courses (latest 6)'
                        },
                        { 
                            category: 'Courses',
                            path: '/api/courses/department/:departmentId', 
                            method: 'GET',
                            description: 'Get courses by department',
                            urlParams: [
                                { name: 'departmentId', description: 'Department ID', required: true }
                            ],
                            queryParams: [
                                { name: 'page', description: 'Page number', required: false },
                                { name: 'per_page', description: 'Items per page', required: false },
                                { name: 'filter[educational_level_id]', description: 'Filter by education level', required: false },
                                { name: 'filter[name]', description: 'Filter by name (partial match)', required: false },
                            ]
                        },
                        { 
                            category: 'Courses',
                            path: '/api/courses/level/:levelId', 
                            method: 'GET',
                            description: 'Get courses by education level',
                            urlParams: [
                                { name: 'levelId', description: 'Education Level ID', required: true }
                            ],
                            queryParams: [
                                { name: 'page', description: 'Page number', required: false },
                                { name: 'per_page', description: 'Items per page', required: false },
                                { name: 'filter[educational_department_id]', description: 'Filter by department', required: false },
                                { name: 'filter[name]', description: 'Filter by name (partial match)', required: false },
                            ]
                        },
                        { 
                            category: 'Courses',
                            path: '/api/courses/education-levels', 
                            method: 'GET',
                            description: 'Get all education levels for filtering'
                        },
                        { 
                            category: 'Courses',
                            path: '/api/courses/:id', 
                            method: 'GET',
                            description: 'Get course details by ID',
                            urlParams: [
                                { name: 'id', description: 'Course ID', required: true }
                            ]
                        },
                        
                        // Instructor Endpoints
                        { 
                            category: 'Instructors',
                            path: '/api/instructors', 
                            method: 'GET',
                            description: 'Get all instructors with pagination',
                            queryParams: [
                                { name: 'page', description: 'Page number', required: false },
                                { name: 'per_page', description: 'Items per page', required: false },
                                { name: 'filter[name]', description: 'Filter by name (partial match)', required: false },
                                { name: 'filter[email]', description: 'Filter by email (partial match)', required: false },
                                { name: 'sort', description: 'Sort field (prefix with - for descending)', required: false },
                            ]
                        },
                        { 
                            category: 'Instructors',
                            path: '/api/instructors/semesters', 
                            method: 'GET',
                            description: 'Get all semesters for filtering'
                        },
                        { 
                            category: 'Instructors',
                            path: '/api/instructors/course/:courseId', 
                            method: 'GET',
                            description: 'Get instructors for a specific course',
                            urlParams: [
                                { name: 'courseId', description: 'Course ID', required: true }
                            ],
                            queryParams: [
                                { name: 'semester_id', description: 'Semester ID for filtering', required: false }
                            ]
                        },
                        { 
                            category: 'Instructors',
                            path: '/api/instructors/:id', 
                            method: 'GET',
                            description: 'Get instructor details with courses',
                            urlParams: [
                                { name: 'id', description: 'Instructor ID', required: true }
                            ],
                            queryParams: [
                                { name: 'semester_id', description: 'Semester ID for filtering', required: false }
                            ]
                        },
                        
                        // Authentication Endpoints
                        { 
                            category: 'Authentication',
                            path: '/api/login', 
                            method: 'POST',
                            description: 'Login user and get token',
                            body: {
                                email: 'user@example.com',
                                password: 'password'
                            }
                        },
                        { 
                            category: 'Authentication',
                            path: '/api/register', 
                            method: 'POST',
                            description: 'Register a new user',
                            body: {
                                name: 'New User',
                                email: 'newuser@example.com',
                                password: 'password',
                                password_confirmation: 'password'
                            }
                        },
                        { 
                            category: 'Authentication',
                            path: '/api/logout', 
                            method: 'POST',
                            description: 'Logout user (requires authentication)',
                            auth: true
                        },
                        { 
                            category: 'Authentication',
                            path: '/api/me', 
                            method: 'GET',
                            description: 'Get authenticated user profile',
                            auth: true
                        }
                    ],
                    selectedEndpoint: null,
                    paramValues: {},
                    requestBody: '',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    headerKeys: {
                        'Content-Type': 'Content-Type',
                        'Accept': 'Accept'
                    },
                    response: null,
                    responseTime: 0,
                    isLoading: false,
                    displayRawResponse: false
                }
            },
            computed: {
                categories() {
                    return [...new Set(this.endpoints.map(e => e.category))];
                },
                filteredEndpoints() {
                    return this.endpoints.filter(endpoint => {
                        // Filter by search query
                        const matchesSearch = this.search === '' || 
                            endpoint.path.toLowerCase().includes(this.search.toLowerCase()) ||
                            (endpoint.description && endpoint.description.toLowerCase().includes(this.search.toLowerCase()));

                        // Filter by category
                        const matchesCategory = !this.selectedCategory || endpoint.category === this.selectedCategory;

                        return matchesSearch && matchesCategory;
                    });
                },
                urlParams() {
                    return this.selectedEndpoint?.urlParams || [];
                },
                queryParams() {
                    return this.selectedEndpoint?.queryParams || [];
                },
                showRequestBody() {
                    return this.selectedEndpoint?.method === 'POST' || 
                           this.selectedEndpoint?.method === 'PUT' || 
                           this.selectedEndpoint?.method === 'PATCH';
                },
                isJson() {
                    try {
                        if (this.response && this.response.data) {
                            JSON.parse(JSON.stringify(this.response.data));
                            return true;
                        }
                        return false;
                    } catch (e) {
                        return false;
                    }
                },
                formattedResponse() {
                    return this.response 
                        ? JSON.stringify(this.response.data, null, 2) 
                        : '';
                },
                rawResponse() {
                    return this.response 
                        ? JSON.stringify(this.response, null, 2) 
                        : '';
                },
                statusClass() {
                    if (!this.response) return '';
                    
                    if (this.response.status >= 200 && this.response.status < 300) {
                        return 'bg-green-100 text-green-800';
                    } else if (this.response.status >= 400 && this.response.status < 500) {
                        return 'bg-yellow-100 text-yellow-800';
                    } else if (this.response.status >= 500) {
                        return 'bg-red-100 text-red-800';
                    }
                    
                    return 'bg-gray-100 text-gray-800';
                }
            },
            methods: {
                methodBadgeClass(method) {
                    switch (method) {
                        case 'GET': return 'bg-blue-100 text-blue-800';
                        case 'POST': return 'bg-green-100 text-green-800';
                        case 'PUT': return 'bg-yellow-100 text-yellow-800';
                        case 'PATCH': return 'bg-purple-100 text-purple-800';
                        case 'DELETE': return 'bg-red-100 text-red-800';
                        default: return 'bg-gray-100 text-gray-800';
                    }
                },
                selectEndpoint(endpoint) {
                    this.selectedEndpoint = endpoint;
                    this.paramValues = {};
                    this.requestBody = endpoint.body ? JSON.stringify(endpoint.body, null, 2) : '';

                    // Add Authorization header if endpoint requires auth
                    if (endpoint.auth && !this.headers['Authorization']) {
                        this.headers['Authorization'] = 'Bearer ';
                        this.headerKeys['Authorization'] = 'Authorization';
                    }
                },
                addHeader() {
                    const newKey = `header-${Object.keys(this.headers).length}`;
                    this.headers[newKey] = '';
                    this.headerKeys[newKey] = '';
                },
                removeHeader(key) {
                    delete this.headers[key];
                    delete this.headerKeys[key];
                },
                async sendRequest() {
                    if (!this.selectedEndpoint) return;

                    this.isLoading = true;
                    this.response = null;
                    
                    try {
                        // Prepare URL with path parameters
                        let url = this.selectedEndpoint.path;
                        if (this.urlParams.length > 0) {
                            this.urlParams.forEach(param => {
                                url = url.replace(`:${param.name}`, this.paramValues[param.name] || '');
                            });
                        }

                        // Prepare query parameters
                        const queryParams = {};
                        if (this.queryParams.length > 0) {
                            this.queryParams.forEach(param => {
                                if (this.paramValues[param.name]) {
                                    queryParams[param.name] = this.paramValues[param.name];
                                }
                            });
                        }

                        // Prepare request config
                        const config = {
                            method: this.selectedEndpoint.method,
                            url: url,
                            params: queryParams,
                            headers: {}
                        };

                        // Prepare headers
                        Object.keys(this.headers).forEach(key => {
                            if (this.headers[key] && this.headerKeys[key]) {
                                config.headers[this.headerKeys[key]] = this.headers[key];
                            }
                        });

                        // Add request body if needed
                        if (this.showRequestBody && this.requestBody) {
                            try {
                                config.data = JSON.parse(this.requestBody);
                            } catch (e) {
                                // If JSON parsing fails, send as plain text
                                config.data = this.requestBody;
                            }
                        }

                        // Send request and record time
                        const startTime = Date.now();
                        const response = await axios(config);
                        this.responseTime = Date.now() - startTime;
                        
                        this.response = {
                            status: response.status,
                            statusText: response.statusText,
                            headers: response.headers,
                            data: response.data
                        };
                    } catch (error) {
                        this.responseTime = Date.now() - startTime;
                        
                        if (error.response) {
                            // The request was made and the server responded with an error status
                            this.response = {
                                status: error.response.status,
                                statusText: error.response.statusText,
                                headers: error.response.headers,
                                data: error.response.data
                            };
                        } else if (error.request) {
                            // The request was made but no response was received
                            this.response = {
                                status: 0,
                                statusText: 'No Response',
                                data: { error: 'The request was made but no response was received' }
                            };
                        } else {
                            // Something happened in setting up the request
                            this.response = {
                                status: 0,
                                statusText: 'Request Error',
                                data: { error: error.message }
                            };
                        }
                    } finally {
                        this.isLoading = false;
                    }
                }
            }
        }).mount('#app');
    </script>
</body>
</html>
