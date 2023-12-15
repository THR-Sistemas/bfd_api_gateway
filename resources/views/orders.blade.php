<!DOCTYPE html>
<html>
<head>
    <link href="https://fonts.googleapis.com/css?family=Roboto:100,300,400,500,700,900" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@mdi/font@6.x/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/vuetify@2.x/dist/vuetify.min.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, minimal-ui">
</head>
<body>
<div id="app">
    <v-app>
        <v-main>
            <v-app-bar
                absolute
                color="white"
                scroll-target="#scrolling-techniques-7"
            >

                <v-toolbar-title>BF DIAS</v-toolbar-title>


            </v-app-bar>
            <v-container class="mt-16">
                <v-card>
                    <v-card-title>Produtos</v-card-title>

                    <v-data-table
                        :headers="headers"
                        :items="products"
                        :items-per-page="-1"
                        class="elevation-0"
                        hide-default-footer
                        :loading="isLoading"
                    >
                        <template v-slot:item.idprd="{ item }">
                            <v-text-field
                                class="mt-5"
                                label="IDPRD"
                                placeholder="Insira o IDPRD"
                                outlined
                                dense
                            ></v-text-field>
                        </template>

                    </v-data-table>
                </v-card>
            </v-container>
        </v-main>
    </v-app>
</div>

<script src="https://cdn.jsdelivr.net/npm/vue@2.x/dist/vue.js"></script>
<script src="https://cdn.jsdelivr.net/npm/vuetify@2.x/dist/vuetify.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/axios/0.26.0/axios.min.js" integrity="sha512-bPh3uwgU5qEMipS/VOmRqynnMXGGSRv+72H/N260MQeXZIK4PG48401Bsby9Nq5P5fz7hy5UGNmC/W1Z51h2GQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<script>
    new Vue({
        el: '#app',
        vuetify: new Vuetify(),
        data: {
            message: 'Vue.js example with CDN',
            headers: [
                {
                    text: 'Nome',
                    align: 'start',
                    value: 'title',
                },

                {
                    text: 'IDPRD',
                    align: 'start',
                    value: 'idprd',
                },


            ],
            products: [],
            isLoading: true

        },

        mounted() {
            this.getProducts()
        },

        methods: {
            async getProducts () {
                this.isLoading = true
                const products = await axios.get('/products')

                this.products = products.data
                this.isLoading = false
            },

            async uploadfile () {
                let formData = new FormData();
                formData.append("file", this.fileSelected);
                axios.post('/api/file', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data'
                    }
                })
            }
        }
    })
</script>
</body>
</html>


