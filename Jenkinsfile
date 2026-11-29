pipeline {
    agent any
    
    environment {
        IMAGE = 'nielldd/pendekin-app'
        TAG = "${env.BUILD_NUMBER}"
    }

    stages {
        stage('Checkout') {
            steps {
                checkout scm
                echo '✅ Kode berhasil di-checkout'
            }
        }
        
        stage('Test') {
            steps {
                echo '🧪 Menjalankan test di container (Stage: test)...'
                sh 'docker build --target test -t ${IMAGE}:test .'
                sh 'docker run --rm ${IMAGE}:test'
            }
        }
        
        stage('Build Image') {
            steps {
                echo '🔨 Building production image (Stage: runtime)...'
                sh "docker build --target runtime -t ${IMAGE}:${TAG} -t ${IMAGE}:latest ."
            }
        }
        
        stage('Push Image') {
            steps {
                echo '📤 Push ke Docker Hub...'
                withCredentials([usernamePassword(credentialsId: 'dockerhub-credentials', usernameVariable: 'USER', passwordVariable: 'PASS')]) {
                    sh 'echo $PASS | docker login -u $USER --password-stdin'
                    sh "docker push ${IMAGE}:${TAG}"
                    sh "docker push ${IMAGE}:latest"
                    sh 'docker logout'
                }
            }
        }
        
        stage('Deploy') {
            steps {
                echo '🚀 Deploy via Docker Compose...'
                sh 'docker compose pull app'
                sh 'docker compose up -d'
                echo '⏳ Menunggu container siap...'
                sh 'sleep 15'
            }
        }
        
        stage('Smoke Test') {
            steps {
                echo '🔍 Smoke Test di port 8000...'
                sh 'curl -fsS http://localhost:8000/up'
                
                script {
                    def code = sh(
                        script: "curl -s -o /dev/null -w '%{http_code}' http://localhost:8000/r/test123", 
                        returnStdout: true
                    ).trim()
                    
                    if (code == '302' || code == '200') {
                        echo "✅ Tantangan K01 OK: Redirect menghasilkan status ${code}"
                    } else {
                        error("❌ Tantangan K01 Gagal: Expected 302/200, got ${code}")
                    }
                }
            }
        }
    }
    
    post {
        success {
            echo '🎉 Pipeline SUKSES: Pendekin ter-deploy dengan aman!'
        }
        failure {
            echo '❌ Pipeline GAGAL: Cek log stage yang berwarna merah.'
        }
        always {
            echo '📊 Membersihkan image test...'
            sh 'docker rmi ${IMAGE}:test || true'
        }
    }
}