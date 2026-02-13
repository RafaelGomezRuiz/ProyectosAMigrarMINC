import { createRouter, createWebHistory } from 'vue-router'
import Photos from './pages/Photos.vue'

export default createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', name: 'Home', component: () => import('./pages/Home.vue') },
    { path: '/albums/:id', name: 'Album', component: () => import('./pages/Album.vue'), props: true },
    {
  path: '/fotos',
  name: 'Photos',
  component: Photos,
},
  ],

})
