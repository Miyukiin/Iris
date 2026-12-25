# Same image as the database, because it contains the matching mysqldump.
FROM mysql:8.0
COPY docker/backup/iris-backup.sh /usr/local/bin/iris-backup
RUN sed -i 's/\r$//' /usr/local/bin/iris-backup && chmod +x /usr/local/bin/iris-backup
ENTRYPOINT ["iris-backup"]
CMD ["schedule"]
