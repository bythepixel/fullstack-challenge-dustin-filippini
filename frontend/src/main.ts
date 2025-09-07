import { createApp } from "vue";
import { createPinia } from "pinia";
import PrimeVue from "primevue/config";
import Aura from "@primeuix/themes/aura";
import "primeicons/primeicons.css";
import "primeflex/primeflex.css";

// PrimeVue components
import DataTable from "primevue/datatable";
import Column from "primevue/column";
import Button from "primevue/button";
import Dialog from "primevue/dialog";
import Skeleton from "primevue/skeleton";
import Card from "primevue/card";
import Avatar from "primevue/avatar";
import Chip from "primevue/chip";
import ProgressSpinner from "primevue/progressspinner";

import App from "./App.vue";
import router from "./router";

import "./assets/main.css";

const app = createApp(App);

app.use(PrimeVue, {
  theme: {
    preset: Aura,
  },
});
app.use(createPinia());
app.use(router);

// Register PrimeVue components globally
app.component("DataTable", DataTable);
app.component("Column", Column);
app.component("Button", Button);
app.component("Dialog", Dialog);
app.component("Skeleton", Skeleton);
app.component("Card", Card);
app.component("Avatar", Avatar);
app.component("Chip", Chip);
app.component("ProgressSpinner", ProgressSpinner);

app.mount("#app");
