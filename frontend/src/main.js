import { createApp } from 'vue'
import App from './App.vue'
import './tabler.css'
import './workspace-design.css'
import './icon-actions.css'

createApp(App, { version: import.meta.env.VITE_WOMBRIX_VERSION }).mount('#app')
