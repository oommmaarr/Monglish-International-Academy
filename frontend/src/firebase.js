import { initializeApp } from 'firebase/app'
import { getDatabase } from 'firebase/database'

const firebaseConfig = {
  apiKey: "AIzaSyAJeie_zX5EVEzhQZ6rOD9UYtlaoVLlkmc",
  authDomain: "workflow-orchestrator-48830.firebaseapp.com",
  databaseURL: "https://workflow-orchestrator-48830-default-rtdb.firebaseio.com",
  projectId: "workflow-orchestrator-48830",
  storageBucket: "workflow-orchestrator-48830.firebasestorage.app",
  messagingSenderId: "628447012950",
  appId: "1:628447012950:web:bf248df1489143ec5a73f7",
  measurementId: "G-MJ0D89VHQE"
}

const firebaseApp = initializeApp(firebaseConfig)
export const db = getDatabase(firebaseApp)
