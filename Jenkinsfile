pipeline {
    agent any
    
    environment {
        IMAGE = 'nielldd/pendekin-app'
        TAG = "${env.BUILD_NUMBER}"
        APP_PORT = '8000'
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
                withCredentials([file(credentialsId: 'pendekin-deploy-env', variable: 'DEPLOY_ENV_FILE')]) {
                    withEnv(["IMAGE_TAG=${TAG}"]) {
                        sh 'docker compose --env-file "$DEPLOY_ENV_FILE" pull app'
                        sh 'docker compose --env-file "$DEPLOY_ENV_FILE" up -d --no-build --wait --wait-timeout 120'
                        sh 'docker compose --env-file "$DEPLOY_ENV_FILE" exec -T app php artisan migrate --force'
                        sh 'docker compose --env-file "$DEPLOY_ENV_FILE" exec -T app php artisan db:seed --force'
                    }
                }
            }
        }
        
        stage('Smoke Test') {
            steps {
                echo '🔍 Smoke Test /health...'
                sh 'curl --fail --silent --show-error --max-time 10 http://localhost:${APP_PORT}/health'
                
                script {
                    def code = sh(
                        script: "curl --silent --output /dev/null --write-out '%{http_code}' --max-time 10 http://localhost:${APP_PORT}/demo01",
                        returnStdout: true
                    ).trim()
                    
                    if (code == '302') {
                        echo "✅ Tantangan K01 OK: Redirect menghasilkan status ${code}"
                    } else {
                        error("❌ Tantangan K01 Gagal: Expected 302, got ${code}")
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