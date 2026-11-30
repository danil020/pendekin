pipeline {
    agent any

    environment {
        IMAGE = 'nielldd/pendekin-app'
        TAG = "${env.BUILD_NUMBER}"
        DOCKER_BUILDKIT = '1'
        COMPOSE = '"C:\\ProgramData\\Docker\\bin\\docker-compose.exe"'
        PATH = "${env.PATH};C:\\Windows\\System32;C:\\Windows"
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
                withCredentials([usernamePassword(credentialsId: 'dockerhub-credentials', usernameVariable: 'USER', passwordVariable: 'PASS')]) {
                    bat 'echo %PASS%| docker login -u %USER% --password-stdin'
                }
                bat 'docker build --target test -t %IMAGE%:test .'
                bat 'docker run --rm %IMAGE%:test'
            }
        }

        stage('Build Image') {
            steps {
                echo '🔨 Building production image (Stage: runtime)...'
                bat 'docker build --target runtime -t %IMAGE%:%TAG% -t %IMAGE%:latest .'
            }
        }

        stage('Push Image') {
            steps {
                echo '📤 Push ke Docker Hub...'
                withCredentials([usernamePassword(credentialsId: 'dockerhub-credentials', usernameVariable: 'USER', passwordVariable: 'PASS')]) {
                    bat 'echo %PASS%| docker login -u %USER% --password-stdin'
                    bat 'docker push %IMAGE%:%TAG%'
                    bat 'docker push %IMAGE%:latest'
                    bat 'docker logout'
                }
            }
        }

        stage('Deploy') {
            steps {
                withCredentials([file(credentialsId: 'pendekin-env', variable: 'ENV_FILE')]) {
                    echo '🚀 Deploy via Docker Compose...'
                    withEnv(["DEPLOY_ENV_FILE=${ENV_FILE}", "IMAGE_TAG=${env.BUILD_NUMBER}"]) {
                        bat '%COMPOSE% --env-file "%ENV_FILE%" pull app'
                        bat '%COMPOSE% --env-file "%ENV_FILE%" up -d'
                    }
                }
            }
        }

        stage('Smoke Test') {
            steps {
                echo '🔍 Smoke Test di port 8000...'
                retry(20) {
                    sleep 5
                    bat 'curl -fsS http://localhost:8000/health'
                }
                script {
                    def code = bat(
                        script: '@curl -s -o NUL -w %%{http_code} http://localhost:8000/test123',
                        returnStdout: true
                    ).trim()

                    if (code == '302') {
                        echo "✅ Tantangan K01 OK: Redirect menghasilkan status 302"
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
            echo 'Pipeline GAGAL: log container di bawah.'
            bat 'docker ps -a'
            bat 'docker logs --tail 80 pendekin-pipeline-app-1 || exit 0'
        }
        always {
            echo '📊 Membersihkan image test...'
            bat 'docker rmi %IMAGE%:test || exit 0'
        }
    }
}
