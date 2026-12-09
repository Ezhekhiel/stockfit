import "./bootstrap";

// Bootstrap 5 & Icons
import * as bootstrap from "bootstrap";
import "bootstrap/dist/css/bootstrap.min.css";
import "bootstrap-icons/font/bootstrap-icons.min.css";

// OverlayScrollbars
import { OverlayScrollbars } from "overlayscrollbars";
import "overlayscrollbars/overlayscrollbars.css";

// ApexCharts
import ApexCharts from "apexcharts";
import "apexcharts/dist/apexcharts.css";

// Font lokal (Source Sans 3)
import "@fontsource/source-sans-3/400.css";
import "@fontsource/source-sans-3/600.css";
import "@fontsource/source-sans-3/700.css";

// Alpine.js
import Alpine from "alpinejs";

// jQuery
import $ from "jquery";

// SweetAlert2
import Swal from "sweetalert2";
import "sweetalert2/dist/sweetalert2.min.css";

// Moment, DateRangePicker, Select2 (digunakan di halaman Stockfit & Lab)
import moment from "moment";
import "daterangepicker";
import "daterangepicker/daterangepicker.css";
import select2 from "select2";
import "select2/dist/css/select2.min.css";

window.bootstrap = bootstrap;
window.OverlayScrollbarsGlobal = { OverlayScrollbars };
window.ApexCharts = ApexCharts;
window.Alpine = Alpine;
window.$ = $;
window.jQuery = $;
window.Swal = Swal;
window.moment = moment;

// Pastikan semua plugin Bootstrap 5 (modal, tab, tooltip, dll.) terdaftar pada $.fn
const bsPlugins = [
    bootstrap.Alert,
    bootstrap.Button,
    bootstrap.Carousel,
    bootstrap.Collapse,
    bootstrap.Dropdown,
    bootstrap.Modal,
    bootstrap.Offcanvas,
    bootstrap.Popover,
    bootstrap.ScrollSpy,
    bootstrap.Tab,
    bootstrap.Toast,
    bootstrap.Tooltip,
];

function registerBootstrapJQueryPlugins(jq) {
    if (!jq || !jq.fn) return;
    bsPlugins.forEach((Plugin) => {
        if (Plugin && Plugin.NAME && Plugin.jQueryInterface && !jq.fn[Plugin.NAME]) {
            jq.fn[Plugin.NAME] = Plugin.jQueryInterface;
            jq.fn[Plugin.NAME].Constructor = Plugin;
        }
    });
}

window.registerBootstrapJQueryPlugins = registerBootstrapJQueryPlugins;
registerBootstrapJQueryPlugins($);

select2();
Alpine.start();
